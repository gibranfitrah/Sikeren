<?php

namespace App\Http\Controllers;

use App\JadwalLayanan;
use App\PetugasLayanan;
use App\RoomBooking;
use App\Support\DressCodeHelper;
use App\Support\PapanNarasiHelper;
use App\Support\PstRotationHelper;
use App\Task;
use App\Venue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicInfoController extends Controller
{
    /**
     * Halaman depan utama (/).
     * Jika pegawai sudah login -> langsung arahkan ke Dashboard.
     * Jika belum login (publik / tamu / pegawai baru membuka) -> tampilkan Portal Informasi Publik.
     */
    public function home(Request $request)
    {
        try {
            if (\Illuminate\Support\Facades\Auth::check() || SsoController::isLoggedIn()) {
                return redirect('/dashboard');
            }
        } catch (\Throwable $e) {
            // Jika pengecekan sesi gagal, tetap tampilkan halaman publik
        }

        return $this->index($request);
    }

    /**
     * Halaman Informasi Publik SIKEREN BPS Provinsi Sulawesi Tenggara
     * Dapat diakses langsung oleh publik/tamu/layar lobi tanpa proses login.
     */
    public function index(Request $request)
    {
        $nowWita = Carbon::now('Asia/Makassar');
        $today = $nowWita->toDateString();
        $todayLabel = $nowWita->copy()->locale('id')->translatedFormat('l, d F Y');

        // 1. Pakaian Dinas Hari Ini
        $dressCode = DressCodeHelper::getTodayDressCode($today);

        // 2. Sinkronisasi & Ambil Data Petugas Layanan Hari Ini
        $pstSesi1 = collect();
        $pstSesi2 = collect();
        $ppidSesi1 = null;
        $ppidSesi2 = null;
        $satpamShift2Kemarin = collect();
        $satpamShift1 = collect();
        $satpamShift2 = collect();
        $csRoster = collect();
        $satpamOpCarbon = PstRotationHelper::getSatpamOperationalDate($nowWita);
        $satpamOpDateStr = $satpamOpCarbon->toDateString();
        $satpamOpLabel = $satpamOpCarbon->copy()->locale('id')->translatedFormat('l, d F Y');
        $satpamPrevCarbon = $satpamOpCarbon->copy()->subDay();
        $satpamPrevDateStr = $satpamPrevCarbon->toDateString();
        $satpamPrevLabel = $satpamPrevCarbon->copy()->locale('id')->translatedFormat('d M Y');

        if (Schema::hasTable('jadwal_layanans')) {
            PstRotationHelper::ensureDatabaseSeeded();
            PstRotationHelper::syncDate($today);
            PstRotationHelper::syncPpidDate($today);
            PstRotationHelper::syncSatpamDate($satpamPrevDateStr);
            PstRotationHelper::syncSatpamDate($satpamOpDateStr);

            $pstRows = JadwalLayanan::where('grup', 'pst')
                ->where('tanggal', $today)
                ->get()
                ->map(function ($r) {
                    $displayNama = !empty($r->pengganti_nama) ? $r->pengganti_nama : $r->nama;
                    $r->display_nama = $displayNama;
                    $r->is_frontliner = PstRotationHelper::isOfficialFrontliner($r->niplama ?? '', $displayNama);
                    return $r;
                })
                ->sort(function ($a, $b) {
                    if ($a->is_frontliner !== $b->is_frontliner) {
                        return $a->is_frontliner ? -1 : 1;
                    }
                    return strcasecmp((string) $a->display_nama, (string) $b->display_nama);
                })
                ->values();

            $pstSesi1 = $pstRows->filter(fn($r) => (int) ($r->sesi ?: 1) === 1)->values();
            $pstSesi2 = $pstRows->filter(fn($r) => (int) ($r->sesi ?: 1) === 2)->values();

            $ppidRows = JadwalLayanan::where('grup', 'ppid')
                ->where('tanggal', $today)
                ->orderBy('sesi')
                ->get();
            $ppidSesi1 = $ppidRows->first(fn($r) => (int) ($r->sesi ?: 1) === 1);
            $ppidSesi2 = $ppidRows->first(fn($r) => (int) ($r->sesi ?: 1) === 2);

            $satpamShift2Kemarin = JadwalLayanan::where('grup', 'satpam')
                ->where('tanggal', $satpamPrevDateStr)
                ->where('sesi', 2)
                ->orderBy('id')
                ->get();
            $satpamRows = JadwalLayanan::where('grup', 'satpam')
                ->where('tanggal', $satpamOpDateStr)
                ->orderBy('sesi')
                ->orderBy('id')
                ->get();
            $satpamShift1 = $satpamRows->filter(fn($r) => (int) ($r->sesi ?: 1) === 1)->values();
            $satpamShift2 = $satpamRows->filter(fn($r) => (int) ($r->sesi ?: 1) === 2)->values();

            $csRosterData = PstRotationHelper::getCsFloorRosterForDate($nowWita);
            $csRoster = collect($csRosterData['assignments'] ?? []);
        }

        // 3. Agenda & Kegiatan Publik (Hari Ini & 7 Hari Mendatang)
        $agendaHariIni = collect();
        $agendaMendatang = collect();
        if (Schema::hasTable('tasks')) {
            $untilStr = $nowWita->copy()->addDays(7)->toDateString();
            $allPublicTasks = Task::where(function ($q) use ($today, $untilStr) {
                    $q->whereBetween('start_date', [$today, $untilStr])
                      ->orWhere(function ($sub) use ($today) {
                          $sub->where('start_date', '<=', $today)
                              ->where('date_akhir', '>=', $today);
                      });
                })
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereNotIn('status', ['Ditolak', 'Dibatalkan', 'Batal']);
                })
                ->orderBy('start_date', 'asc')
                ->orderBy('start_jam', 'asc')
                ->take(30)
                ->get();

            $agendaHariIni = $allPublicTasks->filter(function ($t) use ($today) {
                $s = $t->start_date ? Carbon::parse($t->start_date)->toDateString() : '';
                $e = $t->date_akhir ? Carbon::parse($t->date_akhir)->toDateString() : $s;
                if ($s === '') {
                    return false;
                }
                // Hindari proyek tahunan SIMPATI (> 60 hari, mis. 01 Jan s.d. 31 Des) memenuhi agenda harian publik
                $spanDays = Carbon::parse($s)->diffInDays(Carbon::parse($e)) + 1;
                if ($spanDays > 60) {
                    return $s === $today;
                }
                return $today >= $s && $today <= $e;
            })->values();

            $agendaMendatang = $allPublicTasks->filter(function ($t) use ($today) {
                $s = $t->start_date ? Carbon::parse($t->start_date)->toDateString() : '';
                return $s > $today;
            })->take(10)->values();
        }

        // 4. Status Penggunaan Ruangan Hari Ini
        $ruanganStatus = [];
        $customBookings = collect();
        if (Schema::hasTable('room_bookings')) {
            $todayBookings = RoomBooking::where('booking_date', $today)
                ->where('status', '!=', 'Dibatalkan')
                ->orderBy('start_time', 'asc')
                ->get();

            $venues = Schema::hasTable('venues')
                ? Venue::whereIn('id', [1, 2, 3])->orderBy('id')->get()
                : collect();

            if ($venues->isEmpty()) {
                $venues = collect([
                    (object) ['id' => 1, 'name' => 'Ruang Rapat Lantai 1', 'capacity' => 24],
                    (object) ['id' => 2, 'name' => 'Vicon Lantai 3', 'capacity' => 58],
                    (object) ['id' => 3, 'name' => 'Aula Lantai 4', 'capacity' => 100],
                ]);
            }

            $nowTime = $nowWita->format('H:i:s');
            foreach ($venues as $v) {
                $vBooks = $todayBookings->where('venue_id', $v->id)->values();
                $active = $vBooks->first(fn($b) => $nowTime >= $b->start_time && $nowTime <= $b->end_time);
                $ruanganStatus[] = (object) [
                    'name'      => $v->name,
                    'capacity'  => $v->capacity,
                    'is_in_use' => !is_null($active),
                    'active'    => $active,
                    'bookings'  => $vBooks,
                ];
            }

            $customBookings = $todayBookings->filter(fn($b) => empty($b->venue_id) && !empty($b->nama_ruangan))->values();
        }

        // 5. Papan Narasi, Visi, Misi, Core Values & Maklumat Pelayanan (sinkron dengan Dashboard)
        $rawNarasi = class_exists(PapanNarasiHelper::class)
            ? PapanNarasiHelper::get()
            : [];
        $papanNarasi = [
            'judul'           => trim((string) ($rawNarasi['maklumat_judul'] ?? '')) ?: 'Maklumat Pelayanan BPS Provinsi Sulawesi Tenggara',
            'isi'             => trim((string) ($rawNarasi['maklumat_teks'] ?? '')) ?: 'Dengan ini kami menyatakan sanggup menyelenggarakan pelayanan statistik dan informasi publik sesuai standar pelayanan yang telah ditetapkan secara profesional, integritas, dan amanah.',
            'lokasi'          => trim((string) ($rawNarasi['maklumat_lokasi'] ?? '')) ?: 'Ruang Pelayanan Statistik Terpadu (PST) Lantai 1 BPS Prov. Sultra',
            'visi_badge'      => trim((string) ($rawNarasi['visi_badge'] ?? '')) ?: 'Visi BPS',
            'visi_judul'      => trim((string) ($rawNarasi['visi_judul'] ?? '')) ?: '"Penyedia Data Statistik Berkualitas untuk Indonesia Maju."',
            'visi_teks'       => trim((string) ($rawNarasi['visi_teks'] ?? '')) ?: 'Mengawal integritas metodologi sensus/survei serta menyajikan data statistik yang akurat, mutakhir, dan terpercaya bagi pembangunan daerah dan nasional.',
            'nilai_badge'     => trim((string) ($rawNarasi['nilai_badge'] ?? '')) ?: 'Core Values PIA & BerAKHLAK',
            'nilai_teks'      => trim((string) ($rawNarasi['nilai_teks'] ?? '')) ?: 'Insan BPS memegang teguh nilai inti PIA (Profesional, Integritas, Amanah) serta berorientasi pada ASN BerAKHLAK:',
            'berakhlak_items' => (!empty($rawNarasi['berakhlak_items']) && is_array($rawNarasi['berakhlak_items']))
                ? $rawNarasi['berakhlak_items']
                : ['Berorientasi Pelayanan', 'Akuntabel', 'Kompeten', 'Harmonis', 'Loyal', 'Adaptif', 'Kolaboratif'],
        ];

        return view('publik.index', compact(
            'today',
            'todayLabel',
            'nowWita',
            'dressCode',
            'papanNarasi',
            'pstSesi1',
            'pstSesi2',
            'ppidSesi1',
            'ppidSesi2',
            'satpamShift2Kemarin',
            'satpamShift1',
            'satpamShift2',
            'satpamOpLabel',
            'satpamPrevLabel',
            'satpamOpDateStr',
            'csRoster',
            'agendaHariIni',
            'agendaMendatang',
            'ruanganStatus',
            'customBookings'
        ));
    }
}
