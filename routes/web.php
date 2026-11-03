<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\LoginController;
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

Route::get('gantt', function () {

    $id = task::latest()->first()->id;
    $peserta = User::all();
    $groups = group::join('users', 'users.niplama', 'groups.niplama')->get();
    $master_groups = master_group::all();
    

    return view('gantt',compact('id','peserta','groups','master_groups'));
});


Route::get('/absen-kantor', [PresensiController::class, 'showForm'])->name('absen.form');
Route::post('/absen-kantor/submit', [PresensiController::class, 'submitPresensi'])->name('absen.submit');

Route::get('/check-new-qr', [PresensiController::class, 'checkForNewQRCode'])->name('qr.check');

Route::post('/update-jam/{id}', [PresensiController::class, 'updateJam'])->name('update.jam');

Route::get('rekap', [PresensiController::class, 'index_rekap'])->name('rekap');

Route::get('qr', [PresensiController::class, 'index'])->name('qr');
Route::get('report', [PresensiController::class, 'index_report'])->name('report');
Route::post('/scan/submit', [PresensiController::class, 'submitScan'])->name('submit.scan');
Route::post('/presensi/import', [PresensiController::class, 'import'])->name('presensi.import');

Route::post('/store_surat', [TaskController::class, 'store_surat']);

Route::post('/setuju_rapat', [LihatKegiatanController::class, 'setuju_rapat']);

Route::get('/', [LoginController::class, 'login']);
Route::get('/login', [LoginController::class, 'login'])->name('login');
Route::match(['get', 'post'], '/actionlogin', [LoginController::class, 'actionlogin'])->name('/actionlogin')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('actionlogout', [LoginController::class, 'actionlogout'])->name('actionlogout');
Route::match(['get', 'post'], 'logout', [LoginController::class, 'actionlogout'])->name('logout');
Route::get('/scan-qr/{id}', [KegiatanController::class, 'scanQr'])->where('id','(.*)')->name('rapat.scanQr');

Route::get('/color6/{id}/edit6/',  [BMNController::class, 'update6'])->name('color.update6');
Route::post('/color6/{id}/',  [BMNController::class, 'edit6'])->name('color.edit6');


Route::get('/api/presensi-rapat/{id}', [KegiatanController::class, 'apiStatusPresensi'])->name('api.presensi.status');

// Presensi Kehadiran Rapat (Dapat diakses oleh Pegawai BPS setelah login, atau Tamu Eksternal secara langsung)
Route::get('daftarhadir/{id}', [KegiatanController::class, 'daftarHadir'])->where('id','(.*)')->name('daftarhadir');
Route::post('daftarhadir/submit', [KegiatanController::class, 'submitDaftarHadir'])->name('daftarhadir.submit');
Route::post('/kegiatan/konfirmasi-kehadiran-pst', [KegiatanController::class, 'konfirmasiKehadiranPst'])->name('pst.konfirmasi_kehadiran');

Route::group(['middleware' => 'auth'], function () {
    
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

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
Route::post('/booking-ruangan', [BookingRuanganController::class, 'store'])->name('booking-ruangan.store');
Route::delete('/booking-ruangan/{id}', [BookingRuanganController::class, 'destroy'])->name('booking-ruangan.destroy');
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
Route::get('/agenda/download-word', [KegiatanController::class, 'downloadAgendaWord'])->name('agenda.downloadWord');


Route::get('fullcalender', [LihatKegiatanController::class, 'index']);
Route::post('fullcalenderAjax', [LihatKegiatanController::class, 'ajax']);


Route::get('getPegawai',[KegiatanController::class, 'getPegawai'])->name('getPegawai');
Route::get('qrcode/{id}', [KegiatanController::class, 'generate'])->name('generate');

Route::get('rapat', [RapatController::class, 'index'])->name('rapat');
Route::get('getPegawai',[RapatController::class, 'getPegawai'])->name('getPegawai');
Route::post('rapat.store', [RapatController::class, 'store_rapat'])->name('rapat.store');

Route::get('/surat-masuk', [\App\Http\Controllers\SuratMasukController::class, 'index'])->name('surat-masuk.index');
Route::get('/surat-masuk/create', [\App\Http\Controllers\SuratMasukController::class, 'create'])->name('surat-masuk.create');
Route::post('/surat-masuk', [\App\Http\Controllers\SuratMasukController::class, 'store'])->name('surat-masuk.store');

Route::middleware(['auth'])->group(function () {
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
    Route::post('/admin/simpati/petugas/{id}/update', [\App\Http\Controllers\SimpatiPetugasController::class, 'update'])->name('simpati.petugas.update');
    Route::delete('/admin/simpati/petugas/{id}', [\App\Http\Controllers\SimpatiPetugasController::class, 'destroy'])->name('simpati.petugas.destroy');

    Route::get('/admin/simpati/jadwal', [\App\Http\Controllers\SimpatiJadwalController::class, 'index'])->name('simpati.jadwal.index');
    Route::get('/admin/simpati/jadwal/template', [\App\Http\Controllers\SimpatiJadwalController::class, 'template'])->name('simpati.jadwal.template');
    Route::get('/admin/simpati/jadwal/rekap', [\App\Http\Controllers\SimpatiJadwalController::class, 'rekap'])->name('simpati.jadwal.rekap');
    Route::post('/admin/simpati/jadwal/generate-otomatis', [\App\Http\Controllers\SimpatiJadwalController::class, 'generateOtomatis'])->name('simpati.jadwal.generate_otomatis');
    Route::post('/admin/simpati/jadwal', [\App\Http\Controllers\SimpatiJadwalController::class, 'store'])->name('simpati.jadwal.store');
    Route::post('/admin/simpati/jadwal/upload', [\App\Http\Controllers\SimpatiJadwalController::class, 'upload'])->name('simpati.jadwal.upload');
    Route::post('/admin/simpati/jadwal/{id}/status', [\App\Http\Controllers\SimpatiJadwalController::class, 'updateStatus'])->name('simpati.jadwal.status');
    Route::delete('/admin/simpati/jadwal/{id}', [\App\Http\Controllers\SimpatiJadwalController::class, 'destroy'])->name('simpati.jadwal.destroy');

    Route::get('/admin/simpati/admins', [\App\Http\Controllers\SimpatiAdminController::class, 'index'])->name('simpati.admins.index');
    Route::post('/admin/simpati/admins', [\App\Http\Controllers\SimpatiAdminController::class, 'store'])->name('simpati.admins.store');
    Route::delete('/admin/simpati/admins/{id}', [\App\Http\Controllers\SimpatiAdminController::class, 'destroy'])->name('simpati.admins.destroy');
});