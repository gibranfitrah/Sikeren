<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\RoomBooking;
use App\RoomCapacity;
use App\Venue;
use App\Task;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingRuanganController extends Controller
{
    /**
     * Menampilkan Halaman Booking Ruangan & Time Schedule
     */
    public function index(Request $request)
    {
        $selectedDate = $request->query('date', Carbon::today()->format('Y-m-d'));
        $selectedMonth = $request->query('month', Carbon::parse($selectedDate)->format('Y-m'));
        $viewMode = $request->query('view', 'daily'); // 'daily' | 'monthly'
        $rapatId = $request->query('rapat_id');

        // 1. Data 3 Ruangan Fisik Resmi
        $venues = Venue::whereIn('id', [1, 2, 3])->orderBy('id', 'asc')->get();
        if ($venues->isEmpty()) {
            // Fallback default jika belum ada
            $venues = collect([
                (object)[
                    'id' => 1,
                    'name' => 'Ruang Rapat Lantai 1',
                    'capacity' => 24,
                    'description' => 'Lantai 1 Gedung BPS • Sound System, Proyektor, AC, Podium (Kapasitas s.d 24 Orang)'
                ],
                (object)[
                    'id' => 2,
                    'name' => 'Vicon Lantai 3',
                    'capacity' => 58,
                    'description' => 'Lantai 3 Gedung BPS • Smart TV Display, Camera Vicon 360, Mic Conference Polycom, AC (Kapasitas s.d 58 Orang)'
                ],
                (object)[
                    'id' => 3,
                    'name' => 'Aula Lantai 4',
                    'capacity' => 100,
                    'description' => 'Lantai 4 Gedung BPS • Videotron LED Screen, Sound System Besar, AC Central, Panggung (Kapasitas s.d 100 Orang)'
                ],
            ]);
        }

        // 2. Data 2 Akun Zoom Resmi
        $zoomAccounts = RoomBooking::$zoomAccounts;

        // 3. Data Booking pada Tanggal Terpilih (untuk View Harian & Real-time Availability)
        $dailyBookings = RoomBooking::with('task')
            ->where('booking_date', $selectedDate)
            ->where('status', '!=', 'Dibatalkan')
            ->orderBy('start_time', 'asc')
            ->get();

        // 4. Hitung Status Realtime Ketersediaan Ruangan & Zoom pada Tanggal Terpilih
        $currentTime = Carbon::now()->format('H:i:s');
        $isToday = ($selectedDate === Carbon::today()->format('Y-m-d'));

        $venuesStatus = [];
        foreach ($venues as $venue) {
            $roomBookings = $dailyBookings->where('venue_id', $venue->id);
            $activeNow = null;

            if ($isToday) {
                $activeNow = $roomBookings->first(function ($b) use ($currentTime) {
                    return $currentTime >= $b->start_time && $currentTime <= $b->end_time;
                });
            }

            $venuesStatus[$venue->id] = [
                'venue'        => $venue,
                'is_in_use'    => !is_null($activeNow),
                'current_task' => $activeNow,
                'bookings'     => $roomBookings,
                'total_today'  => $roomBookings->count(),
                'status_label' => $activeNow ? 'Sedang Digunakan' : ($roomBookings->count() > 0 ? 'Ada Jadwal' : 'Kosong / Tersedia'),
                'status_color' => $activeNow ? 'rose' : ($roomBookings->count() > 0 ? 'amber' : 'emerald'),
            ];
        }

        $zoomStatus = [];
        foreach ($zoomAccounts as $key => $zoom) {
            $zBookings = $dailyBookings->where('zoom_account', $key);
            $activeNow = null;

            if ($isToday) {
                $activeNow = $zBookings->first(function ($b) use ($currentTime) {
                    return $currentTime >= $b->start_time && $currentTime <= $b->end_time;
                });
            }

            $zoomStatus[$key] = [
                'info'         => $zoom,
                'is_in_use'    => !is_null($activeNow),
                'current_task' => $activeNow,
                'bookings'     => $zBookings,
                'total_today'  => $zBookings->count(),
                'status_label' => $activeNow ? 'Sedang Digunakan' : ($zBookings->count() > 0 ? 'Ada Jadwal' : 'Kosong / Tersedia'),
                'status_color' => $activeNow ? 'rose' : ($zBookings->count() > 0 ? 'amber' : 'emerald'),
            ];
        }

        // 5. Data Booking Bulanan (untuk View Bulanan)
        $monthCarbon = Carbon::parse($selectedMonth . '-01');
        $monthlyBookings = RoomBooking::with('task')
            ->whereYear('booking_date', $monthCarbon->year)
            ->whereMonth('booking_date', $monthCarbon->month)
            ->where('status', '!=', 'Dibatalkan')
            ->orderBy('booking_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        // 6. Rapat yang baru dibuat (jika ada param rapat_id)
        $selectedRapat = null;
        if ($rapatId) {
            $selectedRapat = Task::find($rapatId);
        }

        // 7. Daftar Rapat yang belum memiliki booking ruangan atau rapat terbaru
        $availableRapats = Task::where('jenis', 'Rapat')
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        // 8. Time Slots untuk Tampilan Harian (08:00 s.d 17:00)
        $timeSlots = [
            '08:00', '09:00', '10:00', '11:00', '12:00',
            '13:00', '14:00', '15:00', '16:00', '17:00'
        ];

        // 9. Notifikasi
        $notifications = \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get();
        $jumlah_notif  = \App\Support\SsoAuth::user()->unreadNotifications()->count();

        // 3b. Booking ruangan lainnya (custom / selain 3 ruangan utama) pada tanggal terpilih
        $customDailyBookings = $dailyBookings->filter(function ($b) {
            return empty($b->venue_id) && in_array($b->tipe_pertemuan, ['offline', 'hybrid'], true) && !empty($b->nama_ruangan);
        })->values();

        return view('booking_ruangan.index', compact(
            'venues',
            'zoomAccounts',
            'venuesStatus',
            'zoomStatus',
            'dailyBookings',
            'customDailyBookings',
            'monthlyBookings',
            'selectedDate',
            'selectedMonth',
            'viewMode',
            'isToday',
            'selectedRapat',
            'availableRapats',
            'timeSlots',
            'notifications',
            'jumlah_notif'
        ));
    }

    /**
     * Menyimpan Booking Ruangan & Akun Zoom Baru
     */
    public function store(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'nama_acara'        => 'required|string|max:255',
            'penyelenggara'     => 'required|string|max:255',
            'jumlah_peserta'    => 'nullable|integer|min:1',
            'tipe_pertemuan'    => 'required|in:offline,online,hybrid',
            'booking_date'      => 'required|date',
            'start_time'        => 'required',
            'end_time'          => 'required|after:start_time',
            'venue_id'            => 'nullable',
            'nama_ruangan_custom' => 'nullable|string|max:255',
            'zoom_account'        => 'nullable|in:zoom_1,zoom_2,eksternal,none',
            'zoom_link_custom'  => 'nullable|string',
            'task_id'           => 'nullable|exists:tasks,id',
            'mic_count'         => 'nullable|string',
            'fasilitas_list'    => 'nullable|array',
            'layout_meja'       => 'nullable|string',
            'sofa_config'       => 'nullable|in:tanpa_sofa,dengan_sofa',
            'keterangan'        => 'nullable|string',
        ], [
            'nama_acara.required'     => 'Nama agenda / rapat wajib diisi.',
            'penyelenggara.required'  => 'Penyelenggara / PJ wajib diisi.',
            'booking_date.required'   => 'Tanggal pelaksanaan wajib diisi.',
            'start_time.required'     => 'Jam mulai wajib diisi.',
            'end_time.required'       => 'Jam selesai wajib diisi.',
            'end_time.after'          => 'Jam selesai harus setelah jam mulai.',
        ]);

        if ($validator->fails()) {
            $firstError = $validator->errors()->first();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $firstError], 422);
            }
            return back()->withErrors($validator)->withInput()->with('error', $firstError);
        }

        $rawVenueId = $request->input('venue_id');
        $isCustomRoom = ($rawVenueId === 'lainnya');
        $customRoomName = trim((string) $request->input('nama_ruangan_custom', ''));
        $venueId = (!$isCustomRoom && is_numeric($rawVenueId)) ? (int) $rawVenueId : null;
        $zoomAccount = $request->zoom_account ?: 'none';

        // Normalisasi sesuai tipe: radio yang disembunyikan (x-show) tetap ter-submit,
        // jadi abaikan zoom untuk offline dan abaikan ruangan untuk online.
        if ($request->tipe_pertemuan === 'offline') {
            $zoomAccount = 'none';
        } elseif ($request->tipe_pertemuan === 'online') {
            $venueId = null;
            $isCustomRoom = false;
            $customRoomName = '';
        }

        // Validasi kebutuhan ruangan/zoom berdasarkan tipe pertemuan
        if ($request->tipe_pertemuan === 'offline') {
            if ($isCustomRoom && $customRoomName === '') {
                $msg = 'Silakan masukkan nama ruangan lainnya yang akan digunakan.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'error' => $msg], 422);
                }
                return back()->withInput()->with('error', $msg);
            }
            if (!$isCustomRoom && !$venueId) {
                $msg = 'Silakan pilih Ruangan Rapat fisik atau pilih "Lainnya" untuk pertemuan Offline.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'error' => $msg], 422);
                }
                return back()->withInput()->with('error', $msg);
            }
        }

        if ($request->tipe_pertemuan === 'online' && $zoomAccount === 'none') {
            $msg = 'Silakan pilih Akun Zoom atau masukkan link Zoom untuk pertemuan Online.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $msg], 422);
            }
            return back()->withInput()->with('error', $msg);
        }

        if ($request->tipe_pertemuan === 'hybrid') {
            if ($isCustomRoom && $customRoomName === '') {
                $msg = 'Silakan masukkan nama ruangan lainnya untuk pertemuan Hybrid.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'error' => $msg], 422);
                }
                return back()->withInput()->with('error', $msg);
            }
            if (!$isCustomRoom && !$venueId) {
                $msg = 'Pertemuan Hybrid memerlukan pemilihan Ruangan Rapat fisik atau Ruangan Lainnya.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'error' => $msg], 422);
                }
                return back()->withInput()->with('error', $msg);
            }
            if ($zoomAccount === 'none') {
                $msg = 'Pertemuan Hybrid memerlukan Akun Zoom atau link meeting.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'error' => $msg], 422);
                }
                return back()->withInput()->with('error', $msg);
            }
        }

        // Deteksi apakah ini mode Reschedule / Perubahan Booking Ruangan yang sudah ada
        $editingBookingId = $request->filled('booking_id') ? (int) $request->input('booking_id') : null;
        $existingBooking = $editingBookingId ? RoomBooking::find($editingBookingId) : null;
        $isReschedule = ($existingBooking !== null);

        if ($isReschedule) {
            $currUser = \App\Support\SsoAuth::user();
            $isOwner = $currUser && ((int) $existingBooking->created_by === (int) $currUser->id);
            $oldHasVenue = !empty($existingBooking->venue_id) || !empty($existingBooking->nama_ruangan);
            $oldHasZoom  = !empty($existingBooking->zoom_account) && $existingBooking->zoom_account !== 'none';
            $canEdit = $isOwner
                || ($currUser && \App\Support\SimpatiRoles::isSuperAdmin($currUser))
                || ($currUser && $oldHasVenue && \App\Support\SimpatiRoles::canManageRuangan($currUser))
                || ($currUser && $oldHasZoom && \App\Support\SimpatiRoles::canManageZoom($currUser));
            if (!$canEdit) {
                $denyMsg = 'Akses ditolak: Perubahan jadwal booking ruangan hanya dapat dilakukan oleh pemohon, Admin Ruangan/Zoom, atau Super Admin.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'error' => $denyMsg], 403);
                }
                return back()->withInput()->with('error', $denyMsg);
            }
        }

        // Cek Konflik Waktu (Anti Double-Booking, termasuk ruangan custom; abaikan booking sendiri saat reschedule)
        $conflicts = RoomBooking::checkConflict(
            $request->booking_date,
            $request->start_time,
            $request->end_time,
            $venueId,
            $zoomAccount,
            $isReschedule ? $existingBooking->id : null,
            $isCustomRoom ? $customRoomName : null
        );

        if (!empty($conflicts)) {
            $errMsg = 'Bentrok Jadwal Terdeteksi! ' . implode(' ', $conflicts);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $errMsg], 422);
            }
            return back()->withInput()->with('error', $errMsg);
        }

        // Nama Ruangan (Resmi atau Custom "Lainnya")
        $venue = $venueId ? Venue::find($venueId) : null;
        $namaRuangan = $isCustomRoom ? $customRoomName : ($venue ? $venue->name : null);

        // Data Zoom
        $zoomLink = null;
        $zoomMeetingId = null;
        $zoomPasscode = null;
        $zoomHostKey = null;

        if (in_array($zoomAccount, ['zoom_1', 'zoom_2'])) {
            $zInfo = RoomBooking::$zoomAccounts[$zoomAccount];
            $zoomLink = $zInfo['link'];
            $zoomMeetingId = $zInfo['meeting_id'];
            $zoomPasscode = $zInfo['passcode'];
        } elseif ($zoomAccount === 'eksternal') {
            $zoomLink = $request->zoom_link_custom;
            $zoomMeetingId = $request->zoom_meeting_id_custom ?? null;
            $zoomPasscode = $request->zoom_passcode_custom ?? null;
        }

        // Susun Data Section A, B, C Sarpras
        $layoutMeja = $request->input('layout_meja', 'Classroom');
        // Normalisasi ejaan lama remote (Theater) ke kanonis backend (Theatre)
        if ($layoutMeja === 'Theater') {
            $layoutMeja = 'Theatre';
        }
        $sofaDepan = $request->input('sofa_depan', 'tanpa');

        // Validasi Matriks Kapasitas Ruangan x Layout x Sofa (dengan fallback aman agar booking tidak macet)
        $sofaConfig = $request->input('sofa_config', RoomCapacity::SOFA_TANPA);
        if (!$request->filled('sofa_config') && $request->filled('sofa_depan')) {
            $sofaConfig = ($sofaDepan === 'dengan') ? RoomCapacity::SOFA_DENGAN : RoomCapacity::SOFA_TANPA;
        }

        if ($venueId && class_exists(RoomCapacity::class) && \Illuminate\Support\Facades\Schema::hasTable('room_capacities')) {
            $capacityInfo = RoomCapacity::lookup($venueId, $layoutMeja, $sofaConfig);
            if ($capacityInfo && $capacityInfo['found']) {
                $sofaLabel = $sofaConfig === RoomCapacity::SOFA_DENGAN ? 'dengan sofa' : 'tanpa sofa';
                if ($sofaConfig === RoomCapacity::SOFA_DENGAN && !$capacityInfo['available']) {
                    $msg = $layoutMeja . ' di ' . ($namaRuangan ?: 'ruangan ini') . ' tidak tersedia dengan sofa depan panggung. Silakan pilih tanpa sofa.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['success' => false, 'error' => $msg], 422);
                    }
                    return back()->withInput()->with('error', $msg);
                }
                $jumlahPesertaInput = $request->input('jumlah_peserta');
                if (!is_null($jumlahPesertaInput) && $jumlahPesertaInput !== '' && !is_null($capacityInfo['capacity']) && (int) $jumlahPesertaInput > $capacityInfo['capacity']) {
                    $msg = 'Jumlah peserta (' . (int) $jumlahPesertaInput . ') melebihi kapasitas ' . ($namaRuangan ?: 'ruangan') . ' – ' . $layoutMeja . ' ' . $sofaLabel . ' (maks ' . $capacityInfo['capacity'] . ' orang).';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['success' => false, 'error' => $msg], 422);
                    }
                    return back()->withInput()->with('error', $msg);
                }
            } else {
                // Fallback kapasitas default ruangan jika layout spesifik belum di-entri di matriks
                $maxCap = $venue ? ($venue->capacity ?: 100) : 100;
                $jumlahPesertaInput = $request->input('jumlah_peserta');
                if (!is_null($jumlahPesertaInput) && $jumlahPesertaInput !== '' && (int) $jumlahPesertaInput > $maxCap) {
                    $msg = 'Jumlah peserta (' . (int) $jumlahPesertaInput . ') melebihi kapasitas ' . ($namaRuangan ?: 'ruangan ini') . ' (maks ' . $maxCap . ' orang).';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['success' => false, 'error' => $msg], 422);
                    }
                    return back()->withInput()->with('error', $msg);
                }
            }
        }

        // Section B: Setup Podium
        $setupPodium = [
            'tipe'               => $request->input('tipe_podium', 'Tanpa Podium'),
            'jumlah_kursi'       => (int) $request->input('jumlah_kursi_podium', 0),
            'sofa_depan'         => $sofaDepan,
            'pasang_spanduk'     => $request->boolean('pasang_spanduk'),
            'keterangan_spanduk' => $request->input('keterangan_spanduk'),
        ];
        $setupPodiumJson = json_encode($setupPodium);

        // Section C: Special Requests (11 Items)
        $specialReqItems = (array) $request->input('special_requests_list', []);
        $micCount = $request->input('mic_count', '0');
        if ($micCount && $micCount !== '0' && $micCount !== 'none') {
            $micLabel = 'Tambah Mic (' . $micCount . ' Mic)';
            if (!in_array($micLabel, $specialReqItems)) {
                array_unshift($specialReqItems, $micLabel);
            }
        }
        $specialRequestsData = [
            'items'     => array_values(array_unique($specialReqItems)),
            'mic_count' => ($micCount && $micCount !== '0' && $micCount !== 'none') ? $micCount : null,
            'lainnya'   => $request->input('special_lainnya'),
        ];
        $specialRequestsJson = json_encode($specialRequestsData);

        // Ringkasan Fasilitas Gabungan untuk Kompatibilitas
        $summaryParts = [];
        if ($layoutMeja) {
            $summaryParts[] = 'Layout: ' . $layoutMeja;
        }
        if ($sofaDepan === 'dengan') {
            $summaryParts[] = 'Dengan Sofa VIP Depan Panggung';
        }
        if (!empty($setupPodium['tipe']) && $setupPodium['tipe'] !== 'Tanpa Podium') {
            $podiumTxt = 'Podium: ' . $setupPodium['tipe'];
            if ($setupPodium['jumlah_kursi'] > 0) {
                $podiumTxt .= ' (' . $setupPodium['jumlah_kursi'] . ' Kursi/Sofa)';
            }
            if ($setupPodium['pasang_spanduk']) {
                $podiumTxt .= ' + Spanduk';
            }
            $summaryParts[] = $podiumTxt;
        }
        if (!empty($specialReqItems)) {
            $summaryParts = array_merge($summaryParts, $specialReqItems);
        }
        if (!empty($request->special_lainnya)) {
            $summaryParts[] = 'Catatan: ' . $request->special_lainnya;
        }
        $fasilitasString = !empty($summaryParts) ? implode(', ', $summaryParts) : null;

        // 1. Simpan Baru atau Perbarui (Reschedule) ke RoomBooking
        $bookingPayload = [
            'task_id'          => $request->task_id ?: null,
            'nama_acara'       => $request->nama_acara,
            'penyelenggara'    => $request->penyelenggara,
            'jumlah_peserta'   => $request->jumlah_peserta ?: null,
            'tipe_pertemuan'   => $request->tipe_pertemuan,
            'venue_id'         => $venueId,
            'nama_ruangan'     => $namaRuangan,
            'fasilitas'        => $fasilitasString,
            'layout_meja'      => $layoutMeja,
            'sofa_config'      => $venueId ? $sofaConfig : null,
            'setup_podium'     => $setupPodiumJson,
            'special_requests' => $specialRequestsJson,
            'zoom_account'     => $zoomAccount,
            'zoom_link'        => $zoomLink,
            'zoom_meeting_id'  => $zoomMeetingId,
            'zoom_passcode'    => $zoomPasscode,
            'zoom_host_key'    => $zoomHostKey,
            'booking_date'     => $request->booking_date,
            'start_time'       => $request->start_time,
            'end_time'         => $request->end_time,
            'status'           => 'Disetujui',
            'keterangan'       => $request->keterangan,
        ];

        if ($isReschedule) {
            $existingBooking->update($bookingPayload);
            $booking = $existingBooking->fresh();
        } else {
            $bookingPayload['created_by'] = \App\Support\SsoAuth::id();
            $booking = RoomBooking::create($bookingPayload);
        }

        // 2. Jika terhubung dengan Task/Rapat, perbarui detail tempat di tabel Task
        if ($request->task_id) {
            $task = Task::find($request->task_id);
            if ($task) {
                $tempatDesc = '';
                if ($request->tipe_pertemuan === 'offline') {
                    $tempatDesc = $namaRuangan;
                } elseif ($request->tipe_pertemuan === 'online') {
                    $tempatDesc = 'Online (' . ($zoomAccount === 'eksternal' ? 'Link Eksternal' : ($zInfo['name'] ?? 'Zoom')) . ')';
                } elseif ($request->tipe_pertemuan === 'hybrid') {
                    $tempatDesc = $namaRuangan . ' & ' . ($zoomAccount === 'eksternal' ? 'Zoom Eksternal' : ($zInfo['name'] ?? 'Zoom'));
                }

                $task->venue_id       = $venueId;
                $task->tempat         = $tempatDesc;
                $task->status_ruangan = 'Disetujui';
                $task->save();
            }
        }

        // Notifikasi Persiapan Spanduk ke Petugas Cleaning Service (CS)
        if (!empty($setupPodium['pasang_spanduk'])) {
            try {
                $csOfficers = \App\PetugasLayanan::grup('cs')->aktif()->get();
                $csUserIds = $csOfficers->pluck('user_id')->filter()->unique()->all();

                $adminCsIds = DB::table('simpati_admin_roles')
                    ->whereIn('role', ['admin_cs', 'admin_satpam_cs'])
                    ->pluck('user_id')
                    ->all();

                $targetNotifyIds = array_values(array_unique(array_merge($csUserIds, $adminCsIds)));
                if (!empty($targetNotifyIds)) {
                    $ketSpanduk = !empty($setupPodium['keterangan_spanduk']) ? (' (' . $setupPodium['keterangan_spanduk'] . ')') : '';
                    $notifMsg = "Penugasan Spanduk: Mohon siapkan & pasang spanduk untuk acara '{$request->nama_acara}'{$ketSpanduk} pada tanggal {$request->booking_date} di {$namaRuangan}.";

                    foreach ($targetNotifyIds as $tId) {
                        DB::table('notifications')->insert([
                            'id'             => (string) \Illuminate\Support\Str::uuid(),
                            'type'           => 'App\Notifications\TugasSpandukNotification',
                            'notifiable_type'=> 'App\User',
                            'notifiable_id'  => $tId,
                            'data'           => json_encode([
                                'title'       => 'Penugasan Persiapan Spanduk',
                                'message'     => $notifMsg,
                                'booking_id'  => $booking->id,
                                'nama_acara'  => $request->nama_acara,
                                'tanggal'     => $request->booking_date,
                                'tempat'      => $namaRuangan,
                                'url'         => route('booking-ruangan.index', ['date' => $request->booking_date]),
                            ]),
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ]);
                    }
                }
            } catch (\Exception $e) {}
        }

        // Notifikasi ke pemohon pemesanan / perubahan jadwal ruangan
        $ruangDisplay = $namaRuangan ?: ($zoomAccount === 'eksternal' ? 'Zoom Eksternal' : (RoomBooking::$zoomAccounts[$zoomAccount]['name'] ?? 'Zoom Meeting'));
        $notifRecipients = array_values(array_filter(array_unique([
            \App\Support\SsoAuth::id(),
            $isReschedule ? ($existingBooking->created_by ?? null) : null,
        ])));

        if (!empty($notifRecipients)) {
            $notifJudul = $isReschedule ? 'Perubahan Booking Ruangan Berhasil' : 'Pemesanan Ruangan Berhasil';
            $notifPesan = $isReschedule
                ? 'Perubahan booking ruangan telah berhasil untuk acara "' . $request->nama_acara . '" (' . $ruangDisplay . ') pada tanggal ' . date('d M Y', strtotime($request->booking_date)) . ' (pukul ' . $request->start_time . ' - ' . $request->end_time . ' WITA).'
                : 'Reservasi ruangan "' . $ruangDisplay . '" untuk acara "' . $request->nama_acara . '" pada tanggal ' . date('d M Y', strtotime($request->booking_date)) . ' (pukul ' . $request->start_time . ' - ' . $request->end_time . ' WITA) telah berhasil dikonfirmasi.';

            foreach ($notifRecipients as $rUid) {
                try {
                    DB::table('notifications')->insert([
                        'id'              => (string) \Illuminate\Support\Str::uuid(),
                        'type'            => 'App\Notifications\BookingRuanganSuccessNotification',
                        'notifiable_type' => 'App\User',
                        'notifiable_id'   => $rUid,
                        'data'            => json_encode([
                            'judul' => $notifJudul,
                            'pesan' => $notifPesan,
                            'url'   => route('booking-ruangan.index', ['date' => $request->booking_date]),
                        ]),
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                } catch (\Exception $e) {}
            }
        }

        $redirectUrl = route('booking-ruangan.index', ['date' => $request->booking_date], false);
        $successMsg = $isReschedule
            ? 'Perubahan booking ruangan telah berhasil.'
            : 'Reservasi ruangan & akun Zoom untuk "' . $request->nama_acara . '" berhasil dikonfirmasi!';

        if ($request->ajax() || $request->wantsJson()) {
            $request->session()->flash('success', $successMsg);
            return response()->json([
                'success'  => true,
                'redirect' => $redirectUrl,
                'message'  => $successMsg,
            ]);
        }

        return redirect($redirectUrl)->with('success', $successMsg);
    }

    /**
     * Membatalkan / Menghapus Booking Ruangan
     */
    public function destroy($id)
    {
        try {
            $booking = RoomBooking::find($id);

            if (!$booking) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'success'  => false,
                        'message'  => 'Data reservasi ruangan tidak ditemukan atau sudah dihapus sebelumnya.',
                        'redirect' => route('booking-ruangan.index', [], false),
                    ], 404);
                }
                return redirect()->back()->with('error', 'Data reservasi ruangan tidak ditemukan atau sudah dihapus sebelumnya.');
            }

            $user = \App\Support\SsoAuth::user();
            $isOwner = $user && ((int)$booking->created_by === (int)$user->id);
            $hasVenue = !empty($booking->venue_id);
            $hasZoom  = !empty($booking->zoom_account) && $booking->zoom_account !== 'none';
            $canDelete = $isOwner
                || ($user && \App\Support\SimpatiRoles::isSuperAdmin($user))
                || ($user && $hasVenue && \App\Support\SimpatiRoles::canManageRuangan($user))
                || ($user && $hasZoom && \App\Support\SimpatiRoles::canManageZoom($user));

            if (!$canDelete) {
                $denyMsg = $hasVenue && !$hasZoom
                    ? 'Akses ditolak: Pembatalan booking ruangan fisik hanya dapat dilakukan oleh pemohon, Admin Ruangan, atau Super Admin.'
                    : ($hasZoom && !$hasVenue
                        ? 'Akses ditolak: Pembatalan booking Zoom hanya dapat dilakukan oleh pemohon, Admin Zoom, atau Super Admin.'
                        : 'Akses ditolak: Anda tidak berwenang membatalkan booking ini.');
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $denyMsg], 403);
                }
                return redirect()->back()->with('error', $denyMsg);
            }

            $namaAcara = $booking->nama_acara ?? 'Kegiatan';
            $tanggalAcara = '-';
            try {
                if (!empty($booking->booking_date)) {
                    $tanggalAcara = \Carbon\Carbon::parse($booking->booking_date)->translatedFormat('d F Y');
                }
            } catch (\Throwable $e) {}

            $targetUserId = $booking->created_by;

            // 1. Update status_ruangan pada Task terkait jika ada
            if (!empty($booking->task_id)) {
                try {
                    $task = Task::find($booking->task_id);
                    if ($task) {
                        $task->status_ruangan = 'Dibatalkan';
                        $task->save();
                        if (!$targetUserId) {
                            $targetUserId = $task->id_user ?? null;
                        }
                    }
                } catch (\Throwable $tErr) {
                    \Illuminate\Support\Facades\Log::warning('Gagal update task status_ruangan: ' . $tErr->getMessage());
                }
            }

            // 2. Kirim Notifikasi kepada Pemohon dan User yang melakukan pembatalan
            $recipients = array_filter(array_unique([$targetUserId, \App\Support\SsoAuth::id()]));

            foreach ($recipients as $uid) {
                try {
                    \Illuminate\Support\Facades\DB::table('notifications')->insert([
                        'id'              => (string) \Illuminate\Support\Str::uuid(),
                        'type'            => 'App\Notifications\BookingRuanganDitolakNotification',
                        'notifiable_type' => 'App\User',
                        'notifiable_id'   => $uid,
                        'data'            => json_encode([
                            'judul'   => 'Booking Ruangan Dibatalkan',
                            'pesan'   => 'Reservasi ruangan untuk acara "' . $namaAcara . '" pada tanggal ' . $tanggalAcara . ' telah berhasil dibatalkan.',
                            'url'     => '/booking-ruangan',
                            'status'  => 'Dibatalkan',
                        ]),
                        'read_at'         => null,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                } catch (\Throwable $nErr) {
                    \Illuminate\Support\Facades\Log::warning('Gagal insert notifikasi pembatalan booking: ' . $nErr->getMessage());
                }
            }

            // 3. Hapus data booking dari database
            $booking->delete();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success'  => true,
                    'message'  => 'Jadwal booking ruangan "' . $namaAcara . '" berhasil dihapus.',
                    'redirect' => route('booking-ruangan.index', [], false),
                ]);
            }

            return redirect()->back()->with('success', 'Jadwal booking ruangan "' . $namaAcara . '" berhasil dihapus.');

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error saat menghapus booking ruangan: ' . $e->getMessage(), [
                'id'    => $id,
                'trace' => $e->getTraceAsString(),
            ]);

            // Buat notifikasi error jika user sedang login
            if (\App\Support\SsoAuth::check()) {
                try {
                    \Illuminate\Support\Facades\DB::table('notifications')->insert([
                        'id'              => (string) \Illuminate\Support\Str::uuid(),
                        'type'            => 'App\Notifications\BookingRuanganDitolakNotification',
                        'notifiable_type' => 'App\User',
                        'notifiable_id'   => \App\Support\SsoAuth::id(),
                        'data'            => json_encode([
                            'judul'   => 'Gagal Membatalkan Booking Ruangan',
                            'pesan'   => 'Terjadi kendala sistem saat membatalkan booking: ' . $e->getMessage(),
                            'url'     => '/booking-ruangan',
                            'status'  => 'Gagal',
                        ]),
                        'read_at'         => null,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                } catch (\Throwable $nErr) {}
            }

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success'  => false,
                    'message'  => 'Terjadi kendala saat membatalkan booking ruangan: ' . $e->getMessage(),
                    'redirect' => route('booking-ruangan.index', [], false),
                ], 500);
            }

            return redirect(route('booking-ruangan.index', [], false))->with('error', 'Terjadi kesalahan saat membatalkan booking ruangan: ' . $e->getMessage());
        }
    }

    /**
     * API JSON Jadwal Booking untuk Interactive Calendar / Scheduler
     */
    public function apiSchedule(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');

        $query = RoomBooking::with('task')->where('status', '!=', 'Dibatalkan');

        if ($start && $end) {
            $query->whereBetween('booking_date', [$start, $end]);
        }

        $bookings = $query->get()->map(function ($b) {
            $color = '#3b82f6'; // default blue
            if ($b->venue_id == 1) $color = '#2563eb'; // Aula Lt 1 (Blue)
            elseif ($b->venue_id == 2) $color = '#7c3aed'; // Vicon Lt 3 (Purple)
            elseif ($b->venue_id == 3) $color = '#059669'; // Aula Lt 4 (Emerald)
            elseif ($b->tipe_pertemuan === 'online') $color = '#0284c7'; // Online (Sky)

            return [
                'id'              => $b->id,
                'title'           => '[' . ($b->nama_ruangan ?: 'Online') . '] ' . $b->nama_acara,
                'start'           => $b->booking_date . 'T' . $b->start_time,
                'end'             => $b->booking_date . 'T' . $b->end_time,
                'backgroundColor' => $color,
                'borderColor'     => $color,
                'textColor'       => '#ffffff',
                'extendedProps'   => [
                    'ruangan'          => $b->nama_ruangan ?? 'Online (Tanpa Ruangan)',
                    'tipe'             => ucfirst($b->tipe_pertemuan),
                    'penyelenggara'    => $b->penyelenggara,
                    'jumlah_peserta'   => $b->jumlah_peserta,
                    'layout_meja'      => $b->layout_meja,
                    'setup_podium'     => $b->setup_podium_data,
                    'special_requests' => $b->special_requests_data,
                    'fasilitas'        => $b->fasilitas,
                    'zoom_account'     => $b->zoom_account,
                    'zoom_link'        => $b->zoom_link,
                    'keterangan'       => $b->keterangan
                ]
            ];
        });

        return response()->json($bookings);
    }

    /**
     * API JSON Matriks Kapasitas untuk Form Booking Dinamis.
     * GET /api/room-capacity?venue_id=1&layout=Theatre&sofa_config=tanpa_sofa
     */
    public function apiCapacity(Request $request)
    {
        $venueId = $request->query('venue_id');
        $layout = $request->query('layout');
        if ($layout === 'Theater') {
            $layout = 'Theatre';
        }
        $sofa = $request->query('sofa_config', RoomCapacity::SOFA_TANPA);

        $venue = $venueId ? Venue::find($venueId) : null;

        $layouts = [];
        if ($venueId) {
            $layouts = RoomCapacity::layoutsForVenue($venueId)->map(function ($row) {
                return [
                    'layout'              => $row->layout,
                    'capacity_without_sofa' => (int) $row->capacity_without_sofa,
                    'capacity_with_sofa'    => is_null($row->capacity_with_sofa) ? null : (int) $row->capacity_with_sofa,
                    'with_sofa_available'   => (bool) $row->with_sofa_available,
                ];
            })->values();
        }

        $lookup = ($venueId && $layout)
            ? RoomCapacity::lookup($venueId, $layout, $sofa)
            : ['found' => false, 'available' => false, 'capacity' => null, 'capacity_without_sofa' => null, 'capacity_with_sofa' => null, 'with_sofa_available' => false];

        $sofaOptions = [];
        if ($lookup['found']) {
            $sofaOptions = [
                ['value' => RoomCapacity::SOFA_TANPA, 'label' => 'Tanpa Sofa', 'available' => true, 'capacity' => $lookup['capacity_without_sofa']],
                ['value' => RoomCapacity::SOFA_DENGAN, 'label' => 'Dengan Sofa Depan Panggung', 'available' => $lookup['with_sofa_available'], 'capacity' => $lookup['capacity_with_sofa']],
            ];
        }

        return response()->json([
            'venue_id'              => $venueId ? (int) $venueId : null,
            'venue_name'            => $venue ? $venue->name : null,
            'layout'                => $layout,
            'sofa_config'           => $sofa,
            'layouts'               => $layouts,
            'sofa_options'          => $sofaOptions,
            'capacity_without_sofa' => $lookup['capacity_without_sofa'],
            'capacity_with_sofa'    => $lookup['capacity_with_sofa'],
            'with_sofa_available'   => $lookup['with_sofa_available'],
            'capacity'              => $lookup['capacity'],
            'available'             => $lookup['found'] && ($sofa !== RoomCapacity::SOFA_DENGAN || $lookup['available']),
        ]);
    }

    /**
     * Ekspor Rekapitulasi Booking Ruangan & Akun Zoom ke Excel (.xlsx)
     */
    public function exportExcel(Request $request)
    {
        $month = $request->query('month', Carbon::today('Asia/Makassar')->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = Carbon::today('Asia/Makassar')->format('Y-m');
        }
        $monthCarbon = Carbon::parse($month . '-01');

        $bookings = RoomBooking::whereYear('booking_date', $monthCarbon->year)
            ->whereMonth('booking_date', $monthCarbon->month)
            ->where('status', '!=', 'Dibatalkan')
            ->orderBy('booking_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        $rows = [];
        foreach ($bookings as $idx => $b) {
            $isCustom = empty($b->venue_id) && in_array($b->tipe_pertemuan, ['offline', 'hybrid'], true);
            $rows[] = [
                $idx + 1,
                $b->booking_date,
                substr((string) $b->start_time, 0, 5) . ' - ' . substr((string) $b->end_time, 0, 5),
                $b->nama_acara,
                $b->penyelenggara ?: '-',
                ucfirst((string) $b->tipe_pertemuan),
                $b->nama_ruangan ?: ($b->tipe_pertemuan === 'online' ? 'Online (Zoom)' : '-'),
                $isCustom ? 'Ruangan Lainnya (Custom)' : ($b->venue_id ? 'Ruangan Resmi BPS' : 'Zoom Daring'),
                $b->jumlah_peserta ?: '-',
                $b->layout_meja ?: '-',
                $b->zoom_account && $b->zoom_account !== 'none' ? strtoupper((string) $b->zoom_account) : '-',
                $b->status ?: 'Disetujui',
                $b->keterangan ?: '-',
            ];
        }

        $headings = [
            'No', 'Tanggal', 'Waktu (WITA)', 'Nama Acara / Rapat', 'Penyelenggara / PJ',
            'Tipe Pertemuan', 'Nama Ruangan', 'Kategori Ruangan', 'Jumlah Peserta',
            'Layout Meja', 'Akun Zoom', 'Status', 'Keterangan'
        ];

        $export = new class($rows, $headings) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\ShouldAutoSize {
            public function __construct(private array $rows, private array $headings) {}
            public function headings(): array { return $this->headings; }
            public function array(): array { return $this->rows; }
        };

        return \Maatwebsite\Excel\Facades\Excel::download($export, 'rekap-booking-ruangan-' . str_replace('-', '', $month) . '.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }
}
