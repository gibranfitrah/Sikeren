<?php

namespace App\Http\Controllers;

use App\JadwalUpacara;
use App\UpacaraCounter;
use App\User;
use App\Support\SimpatiRoles;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SimpatiUpacaraController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && $user->canAccessSimpati(), 403, 'Akses terbatas untuk pengelolaan Petugas Upacara.');

        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->input('bulan', now()->month);
        $wilayah = $request->input('wilayah', $user->kabkot_asal ?: '7400');

        $query = JadwalUpacara::whereYear('tanggal', $tahun);
        if ($bulan && $bulan !== 'all') {
            $query->whereMonth('tanggal', (int) $bulan);
        }
        if ($wilayah && $wilayah !== 'all') {
            $query->where('wilayah', $wilayah);
        }

        $jadwals = $query->orderBy('tanggal', 'desc')->get();

        // Ambil daftar pegawai yang sesuai wilayah satker
        $pegawaiQuery = User::whereNotNull('nama_lengkap')->where('nama_lengkap', '!=', '');
        if ($wilayah && $wilayah !== 'all') {
            $pegawaiQuery->where(function ($q) use ($wilayah) {
                $q->where('kabkot_asal', $wilayah)
                  ->orWhereNull('kabkot_asal');
            });
        }
        $daftarPegawai = $pegawaiQuery->orderBy('nama_lengkap', 'asc')->get();

        // Ambil kandidat Pembina Upacara (Kepala, KPU, Pejabat Madya)
        $pembinaCandidates = User::join('groups', 'groups.niplama', '=', 'users.niplama')
            ->where(function ($q) {
                $q->where('groups.grup', 'like', '%Kepala BPS%')
                  ->orWhere('groups.grup', 'like', '%Madya%')
                  ->orWhere('groups.grup', 'like', '%KPU%')
                  ->orWhere('groups.grup', 'like', '%Koordinator%');
            })
            ->select('users.*')
            ->distinct()
            ->orderBy('users.nama_lengkap', 'asc')
            ->get();

        if ($pembinaCandidates->isEmpty()) {
            $pembinaCandidates = $daftarPegawai->take(10);
        }

        // Rekapitulasi ringkas penugasan upacara tahun berjalan
        $topCounters = UpacaraCounter::where('tahun', $tahun)
            ->select('nama', 'niplama', DB::raw('SUM(jumlah_tugas) as total_tugas'))
            ->groupBy('nama', 'niplama')
            ->orderByDesc('total_tugas')
            ->take(10)
            ->get();

        return view('admin.simpati.upacara.index', compact(
            'jadwals',
            'tahun',
            'bulan',
            'wilayah',
            'daftarPegawai',
            'pembinaCandidates',
            'topCounters'
        ));
    }

    public function store(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && SimpatiRoles::canManageSdm($user), 403, 'Hanya Super Admin dan Admin SDM yang dapat mengelola jadwal Petugas Upacara.');

        $request->validate([
            'tanggal'          => 'required|date',
            'nama_acara'       => 'required|string|max:255',
            'wilayah'          => 'nullable|string|max:100',
            'pembina_nama'     => 'nullable|string|max:200',
            'pemimpin_nama'    => 'nullable|string|max:200',
            'perwira_nama'     => 'nullable|string|max:200',
            'pembaca_uud_nama' => 'nullable|string|max:200',
            'pembaca_doa_nama' => 'nullable|string|max:200',
            'dirigen_nama'     => 'nullable|string|max:200',
            'mc_nama'          => 'nullable|string|max:200',
            'pengibar_1_nama'  => 'nullable|string|max:200',
            'pengibar_2_nama'  => 'nullable|string|max:200',
            'pengibar_3_nama'  => 'nullable|string|max:200',
        ]);

        $tanggal = Carbon::parse($request->input('tanggal'));
        $wilayah = $request->input('wilayah') ?: ($user->kabkot_asal ?: '7400');

        $jadwal = JadwalUpacara::create([
            'tanggal'          => $tanggal->toDateString(),
            'nama_acara'       => $request->input('nama_acara'),
            'wilayah'          => $wilayah,
            'pembina_nama'     => $request->input('pembina_nama'),
            'pemimpin_nama'    => $request->input('pemimpin_nama'),
            'perwira_nama'     => $request->input('perwira_nama'),
            'pembaca_uud_nama' => $request->input('pembaca_uud_nama'),
            'pembaca_doa_nama' => $request->input('pembaca_doa_nama'),
            'dirigen_nama'     => $request->input('dirigen_nama'),
            'mc_nama'          => $request->input('mc_nama'),
            'pengibar_1_nama'  => $request->input('pengibar_1_nama'),
            'pengibar_2_nama'  => $request->input('pengibar_2_nama'),
            'pengibar_3_nama'  => $request->input('pengibar_3_nama'),
            'status'           => $request->input('status', 'Terjadwal'),
            'catatan'          => $request->input('catatan'),
        ]);

        // Rekam / perbarui counter penugasan upacara
        $this->updateCountersFromJadwal($jadwal);

        return redirect()->back()->with('success', 'Jadwal Petugas Upacara pada ' . $tanggal->translatedFormat('d F Y') . ' berhasil disimpan dan counter penugasan telah diperbarui!');
    }

    public function generateOtomatis(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && SimpatiRoles::canManageSdm($user), 403, 'Hanya Super Admin dan Admin SDM yang dapat men-generate jadwal Petugas Upacara.');

        $tanggal = Carbon::parse($request->input('tanggal', now()->toDateString()));
        $namaAcara = $request->input('nama_acara', 'Upacara Bendera Tanggal 17 / Kesadaran Nasional');
        $wilayah = $request->input('wilayah') ?: ($user->kabkot_asal ?: '7400');
        $tahun = $tanggal->year;
        $bulan = $tanggal->month;

        // Ambil Pembina: Kepala, KPU, Madya
        $pembinaCandidates = User::join('groups', 'groups.niplama', '=', 'users.niplama')
            ->where(function ($q) {
                $q->where('groups.grup', 'like', '%Kepala BPS%')
                  ->orWhere('groups.grup', 'like', '%Madya%')
                  ->orWhere('groups.grup', 'like', '%KPU%');
            })
            ->select('users.*')
            ->distinct()
            ->get();

        if ($pembinaCandidates->isEmpty()) {
            $pembinaCandidates = User::whereNotNull('nama_lengkap')->take(10)->get();
        }

        // Cari Pembina yang memiliki counter paling rendah pada tahun ini
        $pembinaCounts = UpacaraCounter::where('tahun', $tahun)
            ->where('peran', 'Pembina Upacara')
            ->pluck('jumlah_tugas', 'nama')
            ->all();

        $selectedPembina = $pembinaCandidates->sortBy(function ($u) use ($pembinaCounts) {
            return $pembinaCounts[$u->nama_lengkap] ?? 0;
        })->first();

        // Ambil Seluruh Pegawai untuk rotasi Pemimpin & Petugas Lain
        $pegawaiList = User::whereNotNull('nama_lengkap')
            ->where('nama_lengkap', '!=', '')
            ->where(function ($q) use ($wilayah) {
                if ($wilayah && $wilayah !== 'all') {
                    $q->where('kabkot_asal', $wilayah)->orWhereNull('kabkot_asal');
                }
            })
            ->get();

        // Ambil counter total petugas tahun ini agar rotasi adil merata
        $allCounts = UpacaraCounter::where('tahun', $tahun)
            ->groupBy('nama')
            ->select('nama', DB::raw('SUM(jumlah_tugas) as total'))
            ->pluck('total', 'nama')
            ->all();

        // Urutkan pegawai dari yang memiliki beban paling rendah
        $sortedStaff = $pegawaiList->reject(function ($u) use ($selectedPembina) {
            return $selectedPembina && $u->id === $selectedPembina->id;
        })->sortBy(function ($u) use ($allCounts) {
            return $allCounts[$u->nama_lengkap] ?? 0;
        })->values();

        $assigned = [];
        $pickNext = function () use (&$sortedStaff, &$assigned) {
            foreach ($sortedStaff as $idx => $st) {
                if (!in_array($st->id, $assigned, true)) {
                    $assigned[] = $st->id;
                    return $st;
                }
            }
            return null;
        };

        $pemimpin = $pickNext();
        $perwira = $pickNext();
        $pembacaUud = $pickNext();
        $pembacaDoa = $pickNext();
        $dirigen = $pickNext();
        $mc = $pickNext();
        $pengibar1 = $pickNext();
        $pengibar2 = $pickNext();
        $pengibar3 = $pickNext();

        $jadwal = JadwalUpacara::create([
            'tanggal'          => $tanggal->toDateString(),
            'nama_acara'       => $namaAcara,
            'wilayah'          => $wilayah,
            'pembina_nama'     => $selectedPembina ? $selectedPembina->nama_lengkap : 'Kepala BPS Sultra',
            'pembina_nip'      => $selectedPembina ? $selectedPembina->niplama : null,
            'pembina_user_id'  => $selectedPembina ? $selectedPembina->id : null,
            'pemimpin_nama'    => $pemimpin ? $pemimpin->nama_lengkap : null,
            'pemimpin_nip'     => $pemimpin ? $pemimpin->niplama : null,
            'pemimpin_user_id' => $pemimpin ? $pemimpin->id : null,
            'perwira_nama'     => $perwira ? $perwira->nama_lengkap : null,
            'pembaca_uud_nama' => $pembacaUud ? $pembacaUud->nama_lengkap : null,
            'pembaca_doa_nama' => $pembacaDoa ? $pembacaDoa->nama_lengkap : null,
            'dirigen_nama'     => $dirigen ? $dirigen->nama_lengkap : null,
            'mc_nama'          => $mc ? $mc->nama_lengkap : null,
            'pengibar_1_nama'  => $pengibar1 ? $pengibar1->nama_lengkap : null,
            'pengibar_2_nama'  => $pengibar2 ? $pengibar2->nama_lengkap : null,
            'pengibar_3_nama'  => $pengibar3 ? $pengibar3->nama_lengkap : null,
            'status'           => 'Terjadwal',
            'catatan'          => 'Generate otomatis sistem rotasi berimbang SIKEREN',
        ]);

        $this->updateCountersFromJadwal($jadwal);

        return redirect()->back()->with('success', 'Petugas Upacara untuk tanggal ' . $tanggal->translatedFormat('d F Y') . ' berhasil di-generate secara adil bergiliran!');
    }

    public function rekap(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && $user->canAccessSimpati(), 403);

        $tahun = (int) $request->input('tahun', now()->year);
        $wilayah = $request->input('wilayah', $user->kabkot_asal ?: '7400');

        $query = UpacaraCounter::where('tahun', $tahun);
        if ($wilayah && $wilayah !== 'all') {
            $query->where('wilayah', $wilayah);
        }

        $records = $query->get();

        $rekapPerPegawai = $records->groupBy('nama')->map(function ($items, $nama) use ($tahun) {
            $first = $items->first();
            $total = $items->sum('jumlah_tugas');
            $pembina = $items->where('peran', 'Pembina Upacara')->sum('jumlah_tugas');
            $pemimpin = $items->where('peran', 'Pemimpin Upacara')->sum('jumlah_tugas');
            $petugasLain = $total - $pembina - $pemimpin;

            return [
                'nama'          => $nama,
                'niplama'       => $first->niplama,
                'wilayah'       => $first->wilayah,
                'tahun'         => $tahun,
                'total_tugas'   => $total,
                'pembina_count' => $pembina,
                'pemimpin_count'=> $pemimpin,
                'petugas_lain'  => $petugasLain,
            ];
        })->sortByDesc('total_tugas')->values();

        return view('admin.simpati.upacara.rekap', compact(
            'rekapPerPegawai',
            'tahun',
            'wilayah'
        ));
    }

    public function destroy($id)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && SimpatiRoles::canManageSdm($user), 403, 'Hanya Super Admin dan Admin SDM yang dapat menghapus jadwal Petugas Upacara.');

        $jadwal = JadwalUpacara::findOrFail($id);
        $tgl = Carbon::parse($jadwal->tanggal)->translatedFormat('d F Y');
        $jadwal->delete();

        return redirect()->back()->with('success', 'Jadwal Upacara pada ' . $tgl . ' berhasil dihapus.');
    }

    protected function updateCountersFromJadwal(JadwalUpacara $jadwal)
    {
        $tanggal = Carbon::parse($jadwal->tanggal);
        $tahun = $tanggal->year;
        $bulan = $tanggal->month;
        $wilayah = $jadwal->wilayah;

        $roles = [
            'pembina_nama'     => 'Pembina Upacara',
            'pemimpin_nama'    => 'Pemimpin Upacara',
            'perwira_nama'     => 'Perwira Upacara',
            'pembaca_uud_nama' => 'Pembaca Teks UUD 1945',
            'pembaca_doa_nama' => 'Pembaca Doa',
            'dirigen_nama'     => 'Dirigen / Konduktor',
            'mc_nama'          => 'Pembawa Acara (MC)',
            'pengibar_1_nama'  => 'Pengibar Bendera (1)',
            'pengibar_2_nama'  => 'Pengibar Bendera (2)',
            'pengibar_3_nama'  => 'Pengibar Bendera (3)',
        ];

        foreach ($roles as $field => $roleLabel) {
            $nama = trim($jadwal->$field ?? '');
            if (empty($nama)) continue;

            $u = User::where('nama_lengkap', $nama)->orWhere('username', $nama)->first();

            $counter = UpacaraCounter::where('nama', $nama)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->where('peran', $roleLabel)
                ->first();

            if ($counter) {
                $counter->jumlah_tugas += 1;
                $counter->save();
            } else {
                UpacaraCounter::create([
                    'user_id'      => $u ? $u->id : null,
                    'niplama'      => $u ? $u->niplama : null,
                    'nama'         => $nama,
                    'wilayah'      => $wilayah,
                    'tahun'        => $tahun,
                    'bulan'        => $bulan,
                    'peran'        => $roleLabel,
                    'jumlah_tugas' => 1,
                ]);
            }
        }
    }
}
