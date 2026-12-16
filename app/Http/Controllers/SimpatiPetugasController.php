<?php

namespace App\Http\Controllers;

use App\PetugasLayanan;
use App\Support\SimpatiRoles;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SimpatiPetugasController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = $this->authorizeSimpati();

        $isSuper    = SimpatiRoles::isSuperAdmin($user);
        $manageable = SimpatiRoles::manageableGrups($user);

        // Strict isolation: Admin yang tidak membawahi grup petugas (mis. Admin SDM, Ruangan, Zoom, Sekretaris)
        // langsung diarahkan ke halaman bidang tugasnya sendiri.
        if (!$isSuper && empty($manageable)) {
            return redirect(SimpatiRoles::homeUrlForAdmin($user))
                ->with('error', 'Halaman Kelola Petugas Layanan bukan bagian dari role admin Anda. Anda diarahkan langsung ke bidang tugas Anda.');
        }

        $defaultTab = (!$isSuper && count($manageable) > 0) ? $manageable[0] : 'pst';
        $tab    = $request->query('tab', $defaultTab);
        $q      = trim((string) $request->query('q', ''));
        $status = $request->query('status', '');
        $tim    = $request->query('tim', '');

        $tabs = $isSuper
            ? array_merge(['pst', 'semua'], array_keys(SimpatiRoles::GRUPS))
            : $manageable;

        if (!in_array($tab, $tabs, true)) {
            if (!$isSuper) {
                return redirect()->route('simpati.petugas.index', ['tab' => $defaultTab])
                    ->with('error', 'Akses dibatasi: Anda hanya dapat mengelola petugas ' . implode(' & ', array_map([SimpatiRoles::class, 'grupLabel'], $manageable)) . '.');
            }
            $tab = $defaultTab;
        }

        $grups = $isSuper
            ? SimpatiRoles::GRUPS
            : array_intersect_key(SimpatiRoles::GRUPS, array_flip($manageable));

        // Auto-seed & pastikan 53 Petugas PST lengkap terdaftar di database
        if (class_exists(\App\Support\PstRotationHelper::class)) {
            \App\Support\PstRotationHelper::ensureDatabaseSeeded();
        }

        $tabCounts = $this->tabCounts();
        $timList   = ($tab === 'semua' && Schema::hasTable('master_groups'))
            ? DB::table('master_groups')->orderBy('grup')->pluck('grup')->all()
            : [];

        if ($tab === 'semua') {
            $totalStaff   = User::bpsStaff()->count();
            $assignedIds  = Schema::hasTable('petugas_layanans')
                ? PetugasLayanan::whereNotNull('user_id')->distinct()->pluck('user_id')->all()
                : [];
            $jumlahBelum  = User::bpsStaff()->whereNotIn('id', $assignedIds)->count();

            $query = User::bpsStaff()
                ->leftJoin(DB::raw('(SELECT uj1.* FROM users_jabatan uj1 INNER JOIN (SELECT id_users, MAX(id) as max_id FROM users_jabatan GROUP BY id_users) uj2 ON uj1.id = uj2.max_id) as latest_jabatan'), 'users.id', '=', 'latest_jabatan.id_users')
                ->select(
                    'users.id', 'users.nama_lengkap', 'users.niplama', 'users.nipbaru',
                    'users.email', 'users.username', 'latest_jabatan.nm_jabatan'
                );

            if ($q !== '') {
                $like = '%' . $q . '%';
                $query->where(function ($qq) use ($like) {
                    $qq->where('users.nama_lengkap', 'like', $like)
                       ->orWhere('users.niplama', 'like', $like)
                       ->orWhere('users.nipbaru', 'like', $like)
                       ->orWhere('users.email', 'like', $like)
                       ->orWhere('latest_jabatan.nm_jabatan', 'like', $like);
                });
            }

            if ($tim !== '') {
                $query->whereIn('users.niplama', function ($sub) use ($tim) {
                    $sub->select('niplama')->from('groups')->where('grup', $tim);
                });
            }

            if ($status === 'belum') {
                $query->whereNotIn('users.id', $assignedIds);
            } elseif ($status === 'sudah') {
                $query->whereIn('users.id', $assignedIds);
            }

            $pegawais = $query->orderBy('users.nama_lengkap', 'asc')->paginate(15)->withQueryString();

            $petugasPerUser = Schema::hasTable('petugas_layanans')
                ? PetugasLayanan::whereIn('user_id', $pegawais->pluck('id'))->get()->groupBy('user_id')
                : collect();

            $niplamas = $pegawais->pluck('niplama')->filter()->all();
            $groupsByNip = [];
            if (!empty($niplamas) && Schema::hasTable('groups')) {
                $groupsRows = DB::table('groups')->whereIn('niplama', $niplamas)->get(['niplama', 'grup']);
                foreach ($groupsRows as $gr) {
                    $groupsByNip[$gr->niplama][] = $gr->grup;
                }
            }

            $rows = $pegawais->getCollection()->map(function ($p) use ($petugasPerUser, $groupsByNip) {
                return [
                    'user'    => $p,
                    'jabatan' => $p->nm_jabatan ?: 'Pegawai BPS',
                    'tims'    => $groupsByNip[$p->niplama] ?? [],
                    'grups'   => $petugasPerUser->get($p->id, collect()),
                    'sudah'   => $petugasPerUser->has($p->id),
                ];
            });

            $pagination = $pegawais;
            $petugasList = collect();
        } else {
            $query = PetugasLayanan::grup($tab)->with('user');

            if ($q !== '') {
                $like = '%' . $q . '%';
                $query->where(function ($qq) use ($like) {
                    $qq->where('nama', 'like', $like)
                       ->orWhere('niplama', 'like', $like)
                       ->orWhere('nipbaru', 'like', $like)
                       ->orWhere('jabatan', 'like', $like);
                });
            }

            $todayDuties = collect();
            if ($tab === 'pst') {
                $query->orderByRaw('CASE WHEN kelompok IS NULL THEN 99 ELSE kelompok END ASC')
                      ->orderBy('urutan', 'asc')
                      ->orderBy('nama', 'asc');
                $perPage = (int) $request->query('per_page', 15);
                if ($perPage <= 0) $perPage = 15;

                if (Schema::hasTable('jadwal_layanans')) {
                    $todayDuties = DB::table('jadwal_layanans')
                        ->where('tanggal', now()->toDateString())
                        ->where('grup', 'pst')
                        ->get()
                        ->keyBy(function($j) {
                            return $j->user_id ?: ($j->niplama ?: $j->nama);
                        });
                }
            } else {
                $query->orderBy('is_aktif', 'desc')->orderBy('nama');
                $perPage = (int) $request->query('per_page', 15);
                if ($perPage <= 0) $perPage = 15;
            }

            $petugasList = $query->paginate($perPage)->withQueryString();
            if ($tab === 'pst' && $q === '' && $petugasList->isEmpty() && class_exists(\App\Support\PstRotationHelper::class)) {
                $all53 = collect(\App\Support\PstRotationHelper::getAll53Officers());
                $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage();
                $petugasList = new \Illuminate\Pagination\LengthAwarePaginator(
                    $all53->forPage($currentPage, $perPage)->values(),
                    $all53->count(),
                    $perPage,
                    $currentPage,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            }
            $pagination  = $petugasList;
            $rows        = collect();
        }

        return view('admin.simpati.petugas', [
            'tab'           => $tab,
            'tabs'          => $tabs,
            'q'             => $q,
            'status'        => $status,
            'tim'           => $tim,
            'grups'         => $grups,
            'manageable'    => $manageable,
            'tabCounts'     => $tabCounts,
            'timList'       => $timList,
            'rows'          => $rows,
            'petugasList'   => $petugasList,
            'pagination'    => $pagination,
            'totalStaff'    => $tab === 'semua' ? User::bpsStaff()->count() : 0,
            'jumlahBelum'   => $tab === 'semua' ? $jumlahBelum : 0,
            'todayDuties'   => $todayDuties ?? collect(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->authorizeSimpati();

        $grups = array_keys(SimpatiRoles::GRUPS);
        $request->validate([
            'grup'             => 'required|in:' . implode(',', $grups),
            'user_id'          => 'required_without:nama|nullable|integer|exists:users,id',
            'nama'             => 'required_without:user_id|nullable|string|max:200',
            'panggilan'        => 'nullable|string|max:50',
            'niplama'          => 'nullable|string|max:15',
            'kategori_petugas' => 'nullable|string|max:30',
            'kelompok'         => 'nullable|integer|min:1|max:99',
            'urutan'           => 'nullable|integer|min:1|max:99',
            'no_wa'            => 'nullable|string|max:30',
            'catatan'          => 'nullable|string|max:500',
        ]);

        $grup = $request->input('grup');
        $this->authorizeGrup($user, $grup);

        $model = new PetugasLayanan();
        $model->grup = $grup;

        if ($request->filled('user_id')) {
            $target = User::findOrFail($request->input('user_id'));

            if (PetugasLayanan::where('user_id', $target->id)->where('grup', $grup)->exists()) {
                return $this->backWithError($request, $target->nama_lengkap . ' sudah terdaftar sebagai ' . SimpatiRoles::grupLabel($grup) . '.');
            }

            $model->user_id  = $target->id;
            $model->nama     = $target->nama_lengkap;
            $model->niplama  = $target->niplama;
            $model->nipbaru  = $target->nipbaru;
            $model->jabatan  = DB::table('users_jabatan')->where('id_users', $target->id)->orderByDesc('id')->value('nm_jabatan');
        } else {
            $namaManual = trim($request->input('nama'));
            if (PetugasLayanan::where('grup', $grup)->where('nama', $namaManual)->exists()) {
                return $this->backWithError($request, $namaManual . ' sudah terdaftar sebagai ' . SimpatiRoles::grupLabel($grup) . '.');
            }

            $model->nama    = $namaManual;
            $model->niplama = $request->input('niplama');
        }

        $model->panggilan        = $request->input('panggilan') ?: ($model->nama ? explode(' ', trim($model->nama))[0] : null);
        $model->kategori_petugas = $request->input('kategori_petugas', ($grup === 'pst' ? 'petugas' : $grup));
        $model->kelompok         = $request->filled('kelompok') ? (int) $request->input('kelompok') : null;
        $model->urutan           = $request->filled('urutan') ? (int) $request->input('urutan') : ($model->kategori_petugas === 'frontliner' ? 1 : 2);
        if ($request->filled('image_path')) {
            $model->image_path = $request->input('image_path');
        }
        $model->is_aktif = true;
        $model->no_wa    = $request->input('no_wa');
        $model->catatan  = $request->input('catatan');
        $model->save();

        return $this->backWithSuccess($request, 'Petugas berhasil ditambahkan ke ' . SimpatiRoles::grupLabel($grup) . '.');
    }

    public function update(Request $request, $id)
    {
        $user = $this->authorizeSimpati();

        $model = PetugasLayanan::findOrFail($id);
        $this->authorizeGrup($user, $model->grup);

        $request->validate([
            'grup'             => 'sometimes|in:' . implode(',', array_keys(SimpatiRoles::GRUPS)),
            'nama'             => 'nullable|string|max:200',
            'panggilan'        => 'nullable|string|max:50',
            'kategori_petugas' => 'nullable|string|max:30',
            'kelompok'         => 'nullable|integer|min:1|max:99',
            'urutan'           => 'nullable|integer|min:1|max:99',
            'is_aktif'         => 'nullable|in:0,1',
            'no_wa'            => 'nullable|string|max:30',
            'catatan'          => 'nullable|string|max:500',
        ]);

        if ($request->filled('grup') && $request->input('grup') !== $model->grup) {
            $this->authorizeGrup($user, $request->input('grup'));
            if (PetugasLayanan::where('grup', $request->input('grup'))->where('user_id', $model->user_id)->exists()) {
                return $this->backWithError($request, $model->nama . ' sudah terdaftar di grup tersebut.');
            }
            $model->grup = $request->input('grup');
        }

        if ($request->filled('nama')) {
            $model->nama = trim($request->input('nama'));
        }

        if ($request->has('panggilan')) {
            $model->panggilan = $request->input('panggilan');
        }

        if ($request->has('kategori_petugas')) {
            $model->kategori_petugas = $request->input('kategori_petugas');
        }

        if ($request->has('kelompok')) {
            $model->kelompok = $request->filled('kelompok') ? (int) $request->input('kelompok') : null;
        }

        if ($request->has('urutan')) {
            $model->urutan = $request->filled('urutan') ? (int) $request->input('urutan') : 2;
        }

        if ($request->has('is_aktif')) {
            $model->is_aktif = $request->input('is_aktif') == '1';
        }

        if ($request->has('no_wa')) {
            $model->no_wa = $request->input('no_wa');
        }

        if ($request->filled('catatan') || $request->has('catatan')) {
            $model->catatan = $request->input('catatan');
        }

        $model->save();

        return $this->backWithSuccess($request, 'Data petugas ' . $model->nama . ' berhasil diperbarui.');
    }

    public function bulkDestroy(Request $request)
    {
        $user = $this->authorizeSimpati();
        $ids = $request->input('ids', []);
        if (empty($ids) || !is_array($ids)) {
            return $this->backWithError($request, 'Tidak ada petugas yang dipilih untuk dihapus.');
        }

        $deleted = 0;
        foreach ($ids as $id) {
            $model = PetugasLayanan::find($id);
            if ($model && SimpatiRoles::canManageGrup($user, $model->grup)) {
                $model->delete();
                $deleted++;
            }
        }

        return $this->backWithSuccess($request, $deleted . ' data petugas berhasil dihapus dari database.');
    }

    public function destroy(Request $request, $id)
    {
        $user = $this->authorizeSimpati();

        $model = PetugasLayanan::findOrFail($id);
        $this->authorizeGrup($user, $model->grup);

        $nama  = $model->nama;
        $grup  = $model->grup;
        $model->delete();

        return $this->backWithSuccess($request, $nama . ' dihapus dari ' . SimpatiRoles::grupLabel($grup) . '. (Akun pegawai tidak ikut terhapus)');
    }

    /** AJAX: pencarian pegawai untuk modal penugasan. */
    public function cariPegawai(Request $request)
    {
        $this->authorizeSimpati();

        $q     = trim((string) $request->query('q', ''));
        $limit = 15;

        $query = User::bpsStaff()
            ->leftJoin(DB::raw('(SELECT uj1.* FROM users_jabatan uj1 INNER JOIN (SELECT id_users, MAX(id) as max_id FROM users_jabatan GROUP BY id_users) uj2 ON uj1.id = uj2.max_id) as latest_jabatan'), 'users.id', '=', 'latest_jabatan.id_users')
            ->select('users.id', 'users.nama_lengkap', 'users.niplama', 'users.nipbaru', 'users.email', 'latest_jabatan.nm_jabatan');

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($qq) use ($like) {
                $qq->where('users.nama_lengkap', 'like', $like)
                   ->orWhere('users.niplama', 'like', $like)
                   ->orWhere('users.nipbaru', 'like', $like);
            });
        }

        $results = $query->orderBy('users.nama_lengkap')->limit($limit)->get();

        $grupsPerUser = Schema::hasTable('petugas_layanans')
            ? PetugasLayanan::whereIn('user_id', $results->pluck('id'))->get()->groupBy('user_id')
            : collect();

        return response()->json([
            'success' => true,
            'data'    => $results->map(fn ($p) => [
                'id'           => $p->id,
                'nama_lengkap' => $p->nama_lengkap,
                'niplama'      => $p->niplama,
                'nipbaru'      => $p->nipbaru,
                'nm_jabatan'   => $p->nm_jabatan ?: 'Pegawai BPS',
                'grups'        => $grupsPerUser->get($p->id, collect())->pluck('grup')->all(),
            ])->values(),
        ]);
    }

    protected function tabCounts(): array
    {
        $counts = [
            'semua' => Schema::hasTable('users') ? User::bpsStaff()->count() : 0,
        ];

        if (!Schema::hasTable('petugas_layanans')) {
            foreach (array_keys(SimpatiRoles::GRUPS) as $grup) {
                $counts[$grup] = 0;
            }

            return $counts;
        }

        $rawCounts = PetugasLayanan::aktif()
            ->select('grup', DB::raw('count(*) as total'))
            ->groupBy('grup')
            ->pluck('total', 'grup')
            ->toArray();

        foreach (array_keys(SimpatiRoles::GRUPS) as $grup) {
            $counts[$grup] = $rawCounts[$grup] ?? 0;
        }

        return $counts;
    }

    protected function authorizeSimpati()
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && $user->canAccessSimpati(), 403, 'Akses terbatas! Halaman ini hanya untuk Administrator, Ketua Tim/PJ, dan role admin SIMPATI.');

        return $user;
    }

    protected function authorizeGrup(User $user, string $grup): void
    {
        abort_unless(SimpatiRoles::canManageGrup($user, $grup), 403, 'Anda tidak berhak mengelola grup ' . SimpatiRoles::grupLabel($grup) . '.');
    }

    protected function backWithSuccess(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }

    protected function backWithError(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->with('error', $message);
    }
}
