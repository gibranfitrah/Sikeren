<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LihatKegiatanController;
use App\Http\Controllers\BMNController;
use App\Http\Controllers\RapatController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DetailKegiatanController;
use App\Http\Controllers\KetuaTimController;
use App\Http\Controllers\SubKegiatanController;
use App\Http\Controllers\TugasSayaController;
use App\Http\Controllers\TimeScheduleController;
use App\Http\Controllers\BookingRuanganController;
use App\kegiatan;
use App\penugasan;
use App\User;
use App\Task;
use App\SubKegiatan;
use App\group;
use App\master_group;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/*
Route::get('/', function () {
    return view('welcome');
});
*/

Route::get('/absen-kantor', [PresensiController::class, 'showForm'])->name('absen.form');
Route::get('/check-new-qr', [PresensiController::class, 'checkForNewQRCode'])->name('qr.check');

Route::get('/', [\App\Http\Controllers\PublicInfoController::class, 'home'])->name('home');
Route::get('/publik', [\App\Http\Controllers\PublicInfoController::class, 'index'])->name('publik.index');
Route::get('/info-publik', [\App\Http\Controllers\PublicInfoController::class, 'index'])->name('publik.info');
Route::get('/login', [LoginController::class, 'login'])->name('login');
Route::match(['get', 'post'], '/actionlogin', [LoginController::class, 'actionlogin'])->name('/actionlogin')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

// Autentikasi SSO BPS & Return Session Laravel (redirect_uri: https://sikeren.web.bps.go.id/sso.php)
Route::get('/sso', [SsoController::class, 'login_sso'])->name('sso.index');
Route::get('/sso/login', [SsoController::class, 'login_sso'])->name('sso.login');
Route::get('/login-sso', [SsoController::class, 'login_sso'])->name('login.sso');
Route::get('/sso/callback', [SsoController::class, 'login_sso_callback'])->name('sso.callback');
Route::get('/login-sso-callback', [SsoController::class, 'login_sso_callback'])->name('login.sso.callback');
Route::get('/sso/handoff', [SsoController::class, 'handoff'])->name('sso.handoff');
Route::get('/sso/mobile-complete', [SsoController::class, 'mobileComplete'])->name('sso.mobile.complete');
Route::get('/sso/status', [SsoController::class, 'status'])->name('sso.status');
Route::get('/sso/internal', [SsoController::class, 'showLogin'])->name('sso.internal');
Route::post('/sso/login', [SsoController::class, 'authenticate'])->name('sso.authenticate')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/sso/internal', [SsoController::class, 'authenticate'])->name('sso.internal.post')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/sso/authorize', [SsoController::class, 'authorizeClient'])->name('sso.authorize');
Route::post('/sso/token', [SsoController::class, 'token'])->name('sso.token')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/sso/verify', [SsoController::class, 'verifyToken'])->name('sso.verify')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/sso/store', [SsoController::class, 'storeFromSso'])->name('sso.store')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/sso/me', [SsoController::class, 'me'])->name('sso.me');
Route::get('/sso/userinfo', [SsoController::class, 'me'])->name('sso.userinfo');
Route::get('/sso/avatar/{filename}', [SsoController::class, 'serveAvatar'])->name('sso.avatar');
Route::match(['get', 'post'], '/sso/logout', [SsoController::class, 'logout'])->name('sso.logout');
Route::get('actionlogout', [LoginController::class, 'actionlogout'])->name('actionlogout');
Route::match(['get', 'post'], 'logout', [LoginController::class, 'actionlogout'])->name('logout');
Route::get('/scan-qr/{id}', [KegiatanController::class, 'scanQr'])->where('id','(.*)')->name('rapat.scanQr');
Route::get('/pst-scan', [\App\Http\Controllers\SimpatiJadwalController::class, 'pstQrScan'])->name('simpati.pst.scan');

// Kartu Identitas Digital & Link QR Permanen Pegawai (untuk ID Card / Lanyard & presensi tanpa HP)
Route::get('/pegawai/{kode}/qr.svg', [\App\Http\Controllers\PegawaiQrController::class, 'downloadQrSvg'])->name('pegawai.qr.svg');
Route::get('/pegawai/{kode}', [\App\Http\Controllers\PegawaiQrController::class, 'show'])->name('pegawai.qr.show');
Route::get('/id-card/{kode}', [\App\Http\Controllers\PegawaiQrController::class, 'show'])->name('pegawai.idcard.show');

Route::get('/api/presensi-rapat/{id}', [KegiatanController::class, 'apiStatusPresensi'])->name('api.presensi.status');

// Presensi Kehadiran Rapat (Dapat diakses oleh Pegawai BPS setelah login, atau Tamu Eksternal secara langsung)
Route::get('daftarhadir/{id}', [KegiatanController::class, 'daftarHadir'])->where('id','(.*)')->name('daftarhadir');
Route::post('daftarhadir/submit', [KegiatanController::class, 'submitDaftarHadir'])->name('daftarhadir.submit');
Route::post('/kegiatan/konfirmasi-kehadiran-pst', [KegiatanController::class, 'konfirmasiKehadiranPst'])->name('pst.konfirmasi_kehadiran');

Route::group(['middleware' => 'auth'], function () {
    
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/papan-narasi', [DashboardController::class, 'updatePapanNarasi'])->name('dashboard.papan_narasi.update');
    Route::post('/dashboard/papan-narasi/reset', [DashboardController::class, 'resetPapanNarasi'])->name('dashboard.papan_narasi.reset');

    // Halaman khusus QR Code Kehadiran Petugas PST (di luar menu Admin / tidak tampil di sidebar, khusus petugas PST bertugas hari ini)
    Route::get('/presensi-pst/qr', [\App\Http\Controllers\SimpatiJadwalController::class, 'pstQr'])->name('pst.qr.page');
    Route::post('/presensi-pst/qr/{id}/status', [\App\Http\Controllers\SimpatiJadwalController::class, 'pstQrCheckin'])->name('pst.qr.status');

    // Direktori Link & QR Kartu Pegawai + Aksi Presensi Cepat via Scan QR Kartu Pegawai
    Route::get('/pegawai-qr', [\App\Http\Controllers\PegawaiQrController::class, 'directory'])->name('pegawai.qr.directory');
    Route::get('/pegawai-qr/export-csv', [\App\Http\Controllers\PegawaiQrController::class, 'exportCsv'])->name('pegawai.qr.export_csv');
    Route::post('/pegawai/{kode}/presensi', [\App\Http\Controllers\PegawaiQrController::class, 'presensiCepat'])->name('pegawai.qr.presensi');
    Route::post('/pegawai/{kode}/foto', [\App\Http\Controllers\PegawaiQrController::class, 'uploadFoto'])->name('pegawai.qr.upload_foto');

    Route::get('gantt', function () {
        $latestTask = task::latest()->first();
        $id = $latestTask ? $latestTask->id : 0;
        $peserta = User::all();
        $groups = group::join('users', 'users.niplama', 'groups.niplama')->get();
        $master_groups = master_group::all();

        return view('gantt', compact('id', 'peserta', 'groups', 'master_groups'));
    });

    Route::post('/absen-kantor/submit', [PresensiController::class, 'submitPresensi'])->name('absen.submit');
    Route::post('/update-jam/{id}', [PresensiController::class, 'updateJam'])->name('update.jam');
    Route::get('rekap', [PresensiController::class, 'index_rekap'])->name('rekap');
    Route::get('qr', [PresensiController::class, 'index'])->name('qr');
    Route::get('report', [PresensiController::class, 'index_report'])->name('report');
    Route::post('/scan/submit', [PresensiController::class, 'submitScan'])->name('submit.scan');
    Route::post('/presensi/import', [PresensiController::class, 'import'])->name('presensi.import');
    Route::post('/store_surat', [TaskController::class, 'store_surat']);
    Route::post('/setuju_rapat', [LihatKegiatanController::class, 'setuju_rapat']);
    Route::get('/color6/{id}/edit6/', [BMNController::class, 'update6'])->name('color.update6');
    Route::post('/color6/{id}/', [BMNController::class, 'edit6'])->name('color.edit6');

    // Portal Akun & Token SSO Pegawai
    Route::get('/sso/account', [SsoController::class, 'account'])->name('sso.account');
    Route::post('/sso/token/refresh', [SsoController::class, 'refreshToken'])->name('sso.token.refresh');
    Route::post('/sso/password', [SsoController::class, 'updatePassword'])->name('sso.password.update');
    Route::post('/sso/avatar', [SsoController::class, 'uploadAvatar'])->name('sso.avatar.upload');
    Route::post('/sso/avatar/reset', [SsoController::class, 'resetAvatar'])->name('sso.avatar.reset');
    Route::post('/sso/switch-role', [SsoController::class, 'switchTestRole'])->name('sso.switch_role');

Route::get('/notification/{id}', [NotificationController::class, 'read'])
    ->name('notification.read');
Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])
    ->name('notification.markAllRead');
Route::post('/notifications/broadcast', [NotificationController::class, 'broadcast'])
    ->name('notification.broadcast');

Route::get('kegiatan', [KegiatanController::class, 'index'])->name('kegiatan');
Route::get('/penugasan', [KegiatanController::class, 'index_penugasan'])->name('penugasan');
Route::get('autocomplete', [KegiatanController::class, 'search'])->name('autocomplete');


Route::get('password', [PresensiController::class, 'showPasswordForm'])->name('password');
Route::post('/user/password', [PresensiController::class, 'updatePassword'])->name('password.update');



Route::delete('postssss/{post}',  [BMNController::class, 'destroy5'])->name('postssss.destroy5');

Route::post('post.store', [KegiatanController::class, 'store'])->name('post.store');
Route::post('/store_penugasan', [KegiatanController::class, 'store_penugasan'])->name('post.store_penugasan');
Route::post('post.tambah_penugasan', [LihatKegiatanController::class, 'tambah_penugasan'])->name('post.tambah_penugasan');

Route::post('post.store_perbaikan', [BMNController::class, 'store_perbaikan'])->name('post.store_perbaikan');

Route::get('/daftar_kegiatan', [KegiatanController::class, 'index2'])->name('kegiatan.daftar');
Route::get('/kelola-kegiatan', [KegiatanController::class, 'index2'])->name('kegiatan.kelola');
Route::get('/notulis', [KegiatanController::class, 'index3']);

// Sub Kegiatan Routes
Route::get('/sub-kegiatan', [SubKegiatanController::class, 'index'])->name('sub-kegiatan.index');
Route::post('/sub-kegiatan', [SubKegiatanController::class, 'store'])->name('sub-kegiatan.store');
Route::put('/sub-kegiatan/{id}', [SubKegiatanController::class, 'update'])->name('sub-kegiatan.update');
Route::delete('/sub-kegiatan/{id}', [SubKegiatanController::class, 'destroy'])->name('sub-kegiatan.destroy');
Route::post('/sub-kegiatan/{id}/progress', [SubKegiatanController::class, 'updateProgress'])->name('sub-kegiatan.progress');
Route::get('/api/sub-kegiatan/task/{id}', [SubKegiatanController::class, 'getByTask'])->name('sub-kegiatan.byTask');

// Kegiatan Saya Routes
Route::get('/kegiatan-saya', [TugasSayaController::class, 'index'])->name('kegiatan-saya.index');
Route::get('/tugas-saya', [TugasSayaController::class, 'index'])->name('tugas-saya.index');

// Time Schedule / Kalender Anggota Routes
Route::get('/time-schedule', [TimeScheduleController::class, 'index'])->name('time-schedule.index');
Route::get('/api/time-schedule/events', [TimeScheduleController::class, 'events'])->name('time-schedule.events');

// Booking & Jadwal Ruangan Rapat
Route::get('/booking-ruangan', [BookingRuanganController::class, 'index'])->name('booking-ruangan.index');
Route::get('/booking-ruangan/export-excel', [BookingRuanganController::class, 'exportExcel'])->name('booking-ruangan.exportExcel');
Route::post('/booking-ruangan', [BookingRuanganController::class, 'store'])->name('booking-ruangan.store');
Route::match(['DELETE', 'POST'], '/booking-ruangan/{id}', [BookingRuanganController::class, 'destroy'])->name('booking-ruangan.destroy');
Route::post('/booking-ruangan/{id}/delete', [BookingRuanganController::class, 'destroy'])->name('booking-ruangan.destroy.post');
Route::get('/api/booking-ruangan/schedule', [BookingRuanganController::class, 'apiSchedule'])->name('booking-ruangan.apiSchedule');
Route::get('/api/room-capacity', [BookingRuanganController::class, 'apiCapacity'])->name('booking-ruangan.apiCapacity');

Route::get('lihatkegiatan/{id}', [KegiatanController::class, 'displayKegiatan'])->where('id','(.*)');
Route::post('/notulen', [KegiatanController::class, 'upload_notulen'])->name('notulen.upload_notulen');
Route::post('/materi', [KegiatanController::class, 'upload_materi'])->name('materi.upload_materi');

Route::post('/update_notulen', [LihatKegiatanController::class, 'updateNotulen'])
    ->name('update_notulen');

Route::get(
    '/detail_kegiatan/{id}',
    'DetailKegiatanController@show'
)->name('detail.kegiatan');

Route::delete('/postss/{id}',  [LihatKegiatanController::class, 'destroy'])->name('postss.destroy')->where('id', '(.*)');
Route::get('daftarkegiatan/{id}', [LihatKegiatanController::class, 'lihatKegiatan'])->where('id','(.*)');


Route::post('/store_notulen', [KegiatanController::class, 'store_notulen']);

Route::get('/bmn', [BMNController::class, 'index']);
Route::get('/pemeliharaan_bmn', [BMNController::class, 'index_pemeliharaan']);

Route::get('/employee/pdf_kegiatan/{id}', [KegiatanController::class, 'createPDF']);
Route::get('/kegiatan/{id}/download-word', [KegiatanController::class, 'downloadWord'])->name('kegiatan.downloadWord');
Route::get('/rapat/{id}/download-word', [KegiatanController::class, 'downloadWord'])->name('rapat.downloadWord');
Route::get('/rapat/{id}/daftar-hadir/pdf', [LihatKegiatanController::class, 'downloadDaftarHadirPdf'])->name('rapat.daftarHadir.pdf');
Route::get('/rapat/{id}/daftar-hadir/excel', [LihatKegiatanController::class, 'downloadDaftarHadirExcel'])->name('rapat.daftarHadir.excel');
Route::post('/rapat/{id}/peserta/status', [LihatKegiatanController::class, 'updateStatusPeserta'])->name('rapat.peserta.status');
Route::get('/agenda/download-word', [KegiatanController::class, 'downloadAgendaWord'])->name('agenda.downloadWord');


Route::get('fullcalender', [LihatKegiatanController::class, 'index']);
Route::post('fullcalenderAjax', [LihatKegiatanController::class, 'ajax']);


Route::get('qrcode/{id}', [KegiatanController::class, 'generate'])->name('generate');

Route::get('rapat', [RapatController::class, 'index'])->name('rapat');
Route::get('getPegawai', [RapatController::class, 'getPegawai'])->name('getPegawai');
Route::post('rapat.store', [RapatController::class, 'store_rapat'])->name('rapat.store');
Route::delete('/rapat/{id}', [RapatController::class, 'destroy'])->name('rapat.destroy');
Route::post('/rapat/{id}/delete', [RapatController::class, 'destroy'])->name('rapat.destroy.post');

Route::get('/surat-masuk', [\App\Http\Controllers\SuratMasukController::class, 'index'])->name('surat-masuk.index');
Route::get('/surat-masuk/create', [\App\Http\Controllers\SuratMasukController::class, 'create'])->name('surat-masuk.create');
Route::post('/surat-masuk', [\App\Http\Controllers\SuratMasukController::class, 'store'])->name('surat-masuk.store');

Route::middleware(['auth'])->group(function () {
    Route::get('/agenda-pj', [\App\Http\Controllers\AgendaPjController::class, 'index'])->name('agenda.pj.index');
    Route::get('/ketua-tim', [KetuaTimController::class, 'index'])->name('ketua-tim.index');
    Route::get('/ketua-tim/create', [KetuaTimController::class, 'create'])->name('ketua-tim.create');
    Route::post('/ketua-tim/store', [KetuaTimController::class, 'store'])->name('ketua-tim.store');
    Route::post('/ketua-tim/upload-template-pst', [KetuaTimController::class, 'uploadTemplatePst'])->name('ketua-tim.upload-pst');
    Route::get('/ketua-tim/{id}', [KetuaTimController::class, 'show'])->name('ketua-tim.show');
    Route::delete('/ketua-tim/{id}', [KetuaTimController::class, 'destroy'])->name('ketua-tim.destroy');
    Route::get('/ketua-tim/{id}/edit', [KetuaTimController::class, 'edit'])->name('ketua-tim.edit');
    Route::put('/ketua-tim/{id}', [KetuaTimController::class, 'update'])->name('ketua-tim.update');
});

Route::get('/disposisi/{id}/show', [\App\Http\Controllers\DisposisiController::class, 'show'])->name('disposisi.show');
Route::get('/disposisi/create/{surat_masuk}', [\App\Http\Controllers\DisposisiController::class, 'create'])->name('disposisi.create');
Route::post('/disposisi', [\App\Http\Controllers\DisposisiController::class, 'store'])->name('disposisi.store');

Route::post('/kegiatan/{id}/approve', [\App\Http\Controllers\KegiatanController::class, 'approve'])->name('kegiatan.approve');
Route::post('/kegiatan/{id}/reject', [\App\Http\Controllers\KegiatanController::class, 'reject'])->name('kegiatan.reject');
Route::post('/kegiatan/{id}/status', [\App\Http\Controllers\KegiatanController::class, 'updateStatus'])->name('kegiatan.updateStatus');

    // Presensi & Tiket QR Rapat
    Route::get('/rapat/tiket-qr/{id}', [\App\Http\Controllers\KegiatanController::class, 'tiketQr'])->name('rapat.tiketQr');
    Route::get('/rapat/cetak-qr/{id}', [\App\Http\Controllers\KegiatanController::class, 'cetakQr'])->name('rapat.cetakQr');
    Route::get('/rapat/verifikasi-kehadiran/{id}', [\App\Http\Controllers\KegiatanController::class, 'verifikasiKehadiran'])->name('rapat.verifikasiKehadiran');

    // SIMPATI API Integration
    Route::get('/admin/simpati', [\App\Http\Controllers\SimpatiController::class, 'index'])->name('simpati.index');
    Route::get('/admin/simpati/filter', [\App\Http\Controllers\SimpatiController::class, 'filter'])->name('simpati.filter');
    Route::post('/admin/simpati/config', [\App\Http\Controllers\SimpatiController::class, 'updateConfig'])->name('simpati.update_config');
    Route::get('/admin/simpati/test', [\App\Http\Controllers\SimpatiController::class, 'testConnection'])->name('simpati.test');
    Route::post('/admin/simpati/sync', [\App\Http\Controllers\SimpatiController::class, 'syncData'])->name('simpati.sync');
    Route::post('/admin/simpati/reset-sync', [\App\Http\Controllers\SimpatiController::class, 'resetAndSync'])->name('simpati.reset_sync');
    Route::post('/admin/simpati/sync-mock', [\App\Http\Controllers\SimpatiController::class, 'syncMockData'])->name('simpati.sync_mock');
    Route::get('/admin/simpati/qr-nametag/{id}', [\App\Http\Controllers\SimpatiController::class, 'qrNametag'])->name('simpati.qr_nametag');
    Route::post('/admin/simpati/pegawai/{id}/update', [\App\Http\Controllers\SimpatiController::class, 'updatePegawai'])->name('simpati.pegawai.update');
    Route::delete('/admin/simpati/pegawai/{id}', [\App\Http\Controllers\SimpatiController::class, 'destroyPegawai'])->name('simpati.pegawai.destroy');
    Route::get('/api/simpati/pegawai', [\App\Http\Controllers\SimpatiController::class, 'getPegawai'])->name('simpati.pegawai');
    Route::get('/api/simpati/tim-kerja', [\App\Http\Controllers\SimpatiController::class, 'getTimKerja'])->name('simpati.tim_kerja');

    // Database Kegiatan & Proyek SIMPATI (Excel Integration & 1 PJ Requirement)
    Route::get('/admin/simpati/proyek/{proyekid}/anggota', [\App\Http\Controllers\SimpatiController::class, 'getProyekAnggota'])->name('simpati.proyek.anggota');
    Route::post('/admin/simpati/proyek/{id}/pj', [\App\Http\Controllers\SimpatiController::class, 'updateProyekPj'])->name('simpati.proyek.pj');
    Route::post('/admin/simpati/proyek/import-excel', [\App\Http\Controllers\SimpatiController::class, 'importExcel'])->name('simpati.proyek.import');

    // Revisi UI/UX SIMPATI: Dashboard, Kelola Petugas, Kelola Jadwal, Kelola Admin
    Route::get('/admin/simpati/dashboard', [\App\Http\Controllers\SimpatiDashboardController::class, 'index'])->name('simpati.dashboard');

    Route::get('/admin/simpati/petugas', [\App\Http\Controllers\SimpatiPetugasController::class, 'index'])->name('simpati.petugas.index');
    Route::get('/admin/simpati/petugas/cari', [\App\Http\Controllers\SimpatiPetugasController::class, 'cariPegawai'])->name('simpati.petugas.cari');
    Route::post('/admin/simpati/petugas', [\App\Http\Controllers\SimpatiPetugasController::class, 'store'])->name('simpati.petugas.store');
    Route::post('/admin/simpati/petugas/bulk-destroy', [\App\Http\Controllers\SimpatiPetugasController::class, 'bulkDestroy'])->name('simpati.petugas.bulk_destroy');
    Route::post('/admin/simpati/petugas/{id}/update', [\App\Http\Controllers\SimpatiPetugasController::class, 'update'])->name('simpati.petugas.update');
    Route::delete('/admin/simpati/petugas/{id}', [\App\Http\Controllers\SimpatiPetugasController::class, 'destroy'])->name('simpati.petugas.destroy');

    Route::get('/admin/simpati/jadwal', [\App\Http\Controllers\SimpatiJadwalController::class, 'index'])->name('simpati.jadwal.index');
    Route::get('/admin/simpati/jadwal/template', [\App\Http\Controllers\SimpatiJadwalController::class, 'template'])->name('simpati.jadwal.template');
    Route::get('/admin/simpati/jadwal/rekap', [\App\Http\Controllers\SimpatiJadwalController::class, 'rekap'])->name('simpati.jadwal.rekap');
    Route::get('/admin/simpati/rekap/export-pusat', [\App\Http\Controllers\SimpatiJadwalController::class, 'exportPusatExcel'])->name('simpati.rekap.export_pusat');
    Route::get('/admin/simpati/pst-qr', function () { return redirect()->route('pst.qr.page'); })->name('simpati.pst.qr');
    Route::post('/admin/simpati/pst-qr/{id}/checkin', [\App\Http\Controllers\SimpatiJadwalController::class, 'pstQrCheckin'])->name('simpati.pst.qr.checkin');
    Route::post('/admin/simpati/jadwal/generate-otomatis', [\App\Http\Controllers\SimpatiJadwalController::class, 'generateOtomatis'])->name('simpati.jadwal.generate_otomatis');
    Route::post('/admin/simpati/jadwal/reset-bulan', [\App\Http\Controllers\SimpatiJadwalController::class, 'resetBulan'])->name('simpati.jadwal.reset_bulan');
    Route::post('/admin/simpati/jadwal', [\App\Http\Controllers\SimpatiJadwalController::class, 'store'])->name('simpati.jadwal.store');
    Route::post('/admin/simpati/jadwal/upload', [\App\Http\Controllers\SimpatiJadwalController::class, 'upload'])->name('simpati.jadwal.upload');
    Route::post('/admin/simpati/jadwal/{id}/status', [\App\Http\Controllers\SimpatiJadwalController::class, 'updateStatus'])->name('simpati.jadwal.status');
    Route::post('/admin/simpati/jadwal/{id}/update', [\App\Http\Controllers\SimpatiJadwalController::class, 'update'])->name('simpati.jadwal.update');
    Route::delete('/admin/simpati/jadwal/{id}', [\App\Http\Controllers\SimpatiJadwalController::class, 'destroy'])->name('simpati.jadwal.destroy');

    Route::get('/admin/simpati/admins', [\App\Http\Controllers\SimpatiAdminController::class, 'index'])->name('simpati.admins.index');
    Route::post('/admin/simpati/admins', [\App\Http\Controllers\SimpatiAdminController::class, 'store'])->name('simpati.admins.store');
    Route::delete('/admin/simpati/admins/{id}', [\App\Http\Controllers\SimpatiAdminController::class, 'destroy'])->name('simpati.admins.destroy');

    // Pengelolaan Pakaian Dinas & Hari Besar
    Route::get('/admin/pakaian-dinas', [\App\Http\Controllers\PakaianDinasController::class, 'index'])->name('admin.pakaian.index');
    Route::post('/admin/pakaian-dinas/store', [\App\Http\Controllers\PakaianDinasController::class, 'storePakaian'])->name('admin.pakaian.store');
    Route::match(['POST', 'PUT', 'PATCH'], '/admin/pakaian-dinas/update/{id}', [\App\Http\Controllers\PakaianDinasController::class, 'updatePakaian'])->name('admin.pakaian.update');
    Route::match(['POST', 'DELETE'], '/admin/pakaian-dinas/destroy/{id}', [\App\Http\Controllers\PakaianDinasController::class, 'destroyPakaian'])->name('admin.pakaian.destroy');
    Route::post('/admin/hari-besar/store', [\App\Http\Controllers\PakaianDinasController::class, 'storeHariBesar'])->name('admin.hari_besar.store');
    Route::match(['POST', 'PUT', 'PATCH'], '/admin/hari-besar/update/{id}', [\App\Http\Controllers\PakaianDinasController::class, 'updateHariBesar'])->name('admin.hari_besar.update');
    Route::match(['POST', 'DELETE'], '/admin/hari-besar/destroy/{id}', [\App\Http\Controllers\PakaianDinasController::class, 'destroyHariBesar'])->name('admin.hari_besar.destroy');
    // Aliases to support both naming styles
    Route::post('/admin/haribesar/store', [\App\Http\Controllers\PakaianDinasController::class, 'storeHariBesar'])->name('admin.haribesar.store');
    Route::post('/admin/haribesar/update/{id}', [\App\Http\Controllers\PakaianDinasController::class, 'updateHariBesar'])->name('admin.haribesar.update');
    Route::delete('/admin/haribesar/destroy/{id}', [\App\Http\Controllers\PakaianDinasController::class, 'destroyHariBesar'])->name('admin.haribesar.destroy');

    // API Pencarian Petugas Pengganti PST (Filter Jadwal Bebas / Tidak Bentrok)
    Route::get('/api/simpati/petugas-pengganti', [\App\Http\Controllers\SimpatiJadwalController::class, 'getEligiblePengganti'])->name('simpati.jadwal.pengganti');

    // Klaim Pengganti PST (Siapa Cepat Dia Dapat), Absensi & Evaluasi Satpam, Ganti CS Per Lantai
    Route::post('/api/simpati/jadwal/{id}/lapor-berhalangan', [\App\Http\Controllers\SimpatiJadwalController::class, 'laporBerhalangan'])->name('simpati.jadwal.lapor_berhalangan');
    Route::get('/api/simpati/jadwal/{id}/claim-status', [\App\Http\Controllers\SimpatiJadwalController::class, 'claimStatus'])->name('simpati.jadwal.claim_status');
    Route::post('/api/simpati/jadwal/{id}/claim', [\App\Http\Controllers\SimpatiJadwalController::class, 'claimReplacement'])->name('simpati.jadwal.claim');
    Route::post('/api/simpati/satpam/absen', [\App\Http\Controllers\SimpatiJadwalController::class, 'satpamAbsen'])->name('simpati.satpam.absen');
    Route::get('/api/simpati/satpam/evaluasi', [\App\Http\Controllers\SimpatiJadwalController::class, 'satpamEvaluasiIndex'])->name('simpati.satpam.evaluasi.index');
    Route::post('/api/simpati/satpam/evaluasi', [\App\Http\Controllers\SimpatiJadwalController::class, 'satpamEvaluasiStore'])->name('simpati.satpam.evaluasi.store');
    Route::get('/admin/simpati/satpam/export-excel', [\App\Http\Controllers\SimpatiJadwalController::class, 'satpamExportExcel'])->name('simpati.satpam.export_excel');
    Route::get('/admin/simpati/satpam/export-pdf', [\App\Http\Controllers\SimpatiJadwalController::class, 'satpamExportPdf'])->name('simpati.satpam.export_pdf');
    Route::post('/api/simpati/cs/ganti', [\App\Http\Controllers\SimpatiJadwalController::class, 'csGanti'])->name('simpati.cs.ganti');

    // Jadwal Pimpinan khusus Time Schedule (Super Admin, Sekretaris Pimpinan Masdiana, & Kepala BPS)
    Route::post('/api/time-schedule/jadwal-pimpinan', [TimeScheduleController::class, 'storeJadwalPimpinan'])->name('time-schedule.pimpinan.store');
    Route::put('/time-schedule/jadwal-pimpinan/{id}', [TimeScheduleController::class, 'updateJadwalPimpinan'])->name('time-schedule.pimpinan.update');
    Route::delete('/time-schedule/jadwal-pimpinan/{id}', [TimeScheduleController::class, 'destroyJadwalPimpinan'])->name('time-schedule.pimpinan.destroy');
    Route::put('/api/time-schedule/jadwal-pimpinan/{id}', [TimeScheduleController::class, 'updateJadwalPimpinan']);
    Route::delete('/api/time-schedule/jadwal-pimpinan/{id}', [TimeScheduleController::class, 'destroyJadwalPimpinan']);

    // Pengelolaan Petugas Upacara & Rekapitulasi Rotasi Berimbang (Bulanan & Tahunan)
    Route::get('/admin/simpati/upacara', [\App\Http\Controllers\SimpatiUpacaraController::class, 'index'])->name('simpati.upacara.index');
    Route::post('/admin/simpati/upacara', [\App\Http\Controllers\SimpatiUpacaraController::class, 'store'])->name('simpati.upacara.store');
    Route::post('/admin/simpati/upacara/generate', [\App\Http\Controllers\SimpatiUpacaraController::class, 'generateOtomatis'])->name('simpati.upacara.generate');
    Route::get('/admin/simpati/upacara/rekap', [\App\Http\Controllers\SimpatiUpacaraController::class, 'rekap'])->name('simpati.upacara.rekap');
    Route::delete('/admin/simpati/upacara/{id}', [\App\Http\Controllers\SimpatiUpacaraController::class, 'destroy'])->name('simpati.upacara.destroy');
});