<?php

namespace App\Http\Controllers;

use App\Support\SimpatiRoles;
use App\Support\SsoAuth;
use App\Task;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;

class AgendaPjController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Halaman khusus Agenda & Rapat Ketua Tim / Penanggung Jawab (PJ).
     * Menampilkan seluruh agenda kegiatan dan rapat yang dipimpin atau dibuat oleh Ketua Tim / PJ.
     */
    public function index(Request $request)
    {
        Task::updateExpiredKegiatanStatus();

        $user = SsoAuth::user();
        if (!$user || !$user->canAccessAgendaPj()) {
            return redirect()->route('dashboard')
                ->with('error', 'Akses ditolak: Halaman Agenda & Rapat PJ hanya tersedia bagi Ketua Tim / Penanggung Jawab (PJ), Pegawai Madya, Kepala BPS, Sekretaris, atau Super Admin.');
        }

        $isLeaderOrSuper = $user->canMonitorAllTasks();

        $defaultScope = $isLeaderOrSuper ? 'semua_pj' : 'milik_saya';
        $scope  = $request->query('scope', $defaultScope);
        if (!$isLeaderOrSuper) {
            // Pegawai biasa / PJ non-pemantau HANYA boleh melihat agenda & rapat yang menjadi tanggung jawab / miliknya sendiri
            $scope = 'milik_saya';
        } elseif (!in_array($scope, ['milik_saya', 'semua_pj'], true)) {
            $scope = $defaultScope;
        }

        $jenisFilter  = trim((string) $request->query('jenis', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $pjFilter     = trim((string) $request->query('pj', ''));
        $search       = trim((string) $request->query('q', ''));

        $todayStr = Carbon::now('Asia/Makassar')->format('Y-m-d');

        // Ambil seluruh Rapat & Kegiatan (kecuali Jadwal Pimpinan khusus Time Schedule) yang memiliki PJ / Pemimpin / Pembuat
        $hasIdUserCol    = Schema::hasColumn('tasks', 'id_user');
        $hasCreatedByCol = Schema::hasColumn('tasks', 'created_by');
        $hasDibuatOlehCol = Schema::hasColumn('tasks', 'dibuat_oleh');

        $rawTasks = Task::with(['creator', 'penugasans', 'subKegiatans'])
            ->where(function ($q) {
                $q->whereNull('jenis')->orWhere('jenis', '!=', 'Jadwal Pimpinan');
            })
            ->where(function ($q) use ($hasIdUserCol, $hasCreatedByCol, $hasDibuatOlehCol) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('penanggung_jawab')->where('penanggung_jawab', '!=', '');
                })
                ->orWhere(function ($sub) {
                    $sub->whereNotNull('pemimpin')->where('pemimpin', '!=', '');
                });
                if ($hasIdUserCol) {
                    $q->orWhereNotNull('id_user');
                }
                if ($hasCreatedByCol) {
                    $q->orWhereNotNull('created_by');
                }
                if ($hasDibuatOlehCol) {
                    $q->orWhere(function ($sub) {
                        $sub->whereNotNull('dibuat_oleh')->where('dibuat_oleh', '!=', '');
                    });
                }
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        // Filter kepemilikan PJ untuk tab "Milik Saya sebagai PJ"
        $isOwnedOrLedByUser = function ($task) use ($user): bool {
            if (!$user) {
                return false;
            }
            if ($user->matchesPersonIdentifier($task->penanggung_jawab ?? null)) {
                return true;
            }
            if ($user->matchesPersonIdentifier($task->pemimpin ?? null)) {
                return true;
            }
            if (!empty($task->id_user) && (int) $task->id_user === (int) $user->id) {
                return true;
            }
            if (!empty($task->created_by) && (int) $task->created_by === (int) $user->id) {
                return true;
            }
            if (!empty($task->dibuat_oleh) && $user->matchesPersonIdentifier($task->dibuat_oleh)) {
                return true;
            }
            return false;
        };

        $myPjTasks = $rawTasks->filter($isOwnedOrLedByUser)->values();
        $baseList  = ($scope === 'milik_saya' || !$isLeaderOrSuper) ? $myPjTasks : $rawTasks;

        // Kumpulkan daftar unik nama Ketua Tim / PJ untuk dropdown filter (dibatasi ke data yang boleh dilihat user)
        $pjSource  = $isLeaderOrSuper ? $rawTasks : $myPjTasks;
        $pjOptions = $pjSource
            ->map(fn ($t) => trim((string) ($t->penanggung_jawab ?: ($t->pemimpin ?: ''))))
            ->filter(fn ($v) => $v !== '' && strtolower($v) !== 'administrator')
            ->unique()
            ->sort()
            ->values();

        // Hitung status terstandarisasi tiap item
        $resolveStatus = function ($t) use ($todayStr): string {
            $isRapat = strtolower((string) ($t->jenis ?? '')) === 'rapat';
            $isSelesai = strtolower((string) ($t->status ?? '')) === 'selesai'
                || (int) ($t->notulen_selesai ?? 0) === 1
                || (int) ($t->progress ?? 0) >= 100;

            if ($isSelesai) {
                return 'selesai';
            }
            if ($isRapat && (int) ($t->setuju_rapat ?? 0) === 3) {
                return 'ditolak';
            }
            if ($isRapat && (int) ($t->setuju_rapat ?? 0) === 0) {
                $endDate = $t->date_akhir ?: ($t->start_date ?: $todayStr);
                if ($endDate < $todayStr) {
                    return 'lewat';
                }
                return 'menunggu';
            }
            return 'berjalan';
        };

        // Statistik KPI sebelum filter tambahan
        $stats = [
            'total'     => $baseList->count(),
            'rapat'     => $baseList->filter(fn ($t) => strtolower((string) ($t->jenis ?? '')) === 'rapat')->count(),
            'kegiatan'  => $baseList->filter(fn ($t) => strtolower((string) ($t->jenis ?? '')) !== 'rapat')->count(),
            'menunggu'  => $baseList->filter(fn ($t) => $resolveStatus($t) === 'menunggu')->count(),
            'selesai'   => $baseList->filter(fn ($t) => $resolveStatus($t) === 'selesai')->count(),
            'my_count'  => $myPjTasks->count(),
            'all_count' => $rawTasks->count(),
        ];

        // Terapkan filter pencarian, jenis, PJ, dan status
        $filtered = $baseList->filter(function ($t) use ($jenisFilter, $statusFilter, $pjFilter, $search, $resolveStatus) {
            if ($jenisFilter === 'Rapat' && strtolower((string) ($t->jenis ?? '')) !== 'rapat') {
                return false;
            }
            if ($jenisFilter === 'Kegiatan' && strtolower((string) ($t->jenis ?? '')) === 'rapat') {
                return false;
            }
            if ($statusFilter !== '' && $resolveStatus($t) !== $statusFilter) {
                return false;
            }
            if ($pjFilter !== '') {
                $pjStr = strtolower(trim((string) ($t->penanggung_jawab ?? '') . ' ' . ($t->pemimpin ?? '')));
                if (!str_contains($pjStr, strtolower($pjFilter))) {
                    return false;
                }
            }
            if ($search !== '') {
                $hay = strtolower(
                    ($t->text ?? '') . ' ' .
                    ($t->agenda ?? '') . ' ' .
                    ($t->tim ?? '') . ' ' .
                    ($t->penanggung_jawab ?? '') . ' ' .
                    ($t->pemimpin ?? '') . ' ' .
                    ($t->tempat ?? '')
                );
                if (!str_contains($hay, strtolower($search))) {
                    return false;
                }
            }
            return true;
        })->values();

        // Tambahkan metadata status, hak persetujuan & hak hapus untuk tampilan
        $enriched = $filtered->map(function ($t) use ($resolveStatus, $user, $isLeaderOrSuper, $isOwnedOrLedByUser) {
            $t->pj_status_key = $resolveStatus($t);
            $t->can_approve_now = $user
                && strtolower((string) ($t->jenis ?? '')) === 'rapat'
                && (int) ($t->setuju_rapat ?? 0) === 0
                && $t->pj_status_key === 'menunggu'
                && $user->canApproveTask($t);
            $t->can_delete = (bool) ($isLeaderOrSuper || $isOwnedOrLedByUser($t));
            return $t;
        });

        $perPage = 15;
        $currentPage = Paginator::resolveCurrentPage() ?: 1;
        $items = new LengthAwarePaginator(
            $enriched->forPage($currentPage, $perPage)->values(),
            $enriched->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('agenda_pj.index', [
            'items'           => $items,
            'stats'           => $stats,
            'scope'           => $scope,
            'jenisFilter'     => $jenisFilter,
            'statusFilter'    => $statusFilter,
            'pjFilter'        => $pjFilter,
            'search'          => $search,
            'pjOptions'       => $pjOptions,
            'isLeaderOrSuper' => $isLeaderOrSuper,
        ]);
    }
}
