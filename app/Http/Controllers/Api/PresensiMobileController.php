<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\User;
use App\Task;
use App\penugasan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PresensiMobileController extends Controller
{
    private function hasIdKegiatanCol(): bool
    {
        return Schema::hasColumn('presensis', 'id_kegiatan');
    }

    private function hasJenisPresensiCol(): bool
    {
        return Schema::hasColumn('presensis', 'jenis_presensi');
    }

    /**
     * Filter agar hanya membaca baris presensi harian kantor (id_kegiatan IS NULL & jenis_presensi = 'harian').
     */
    private function applyHarianScope($query)
    {
        if ($this->hasIdKegiatanCol()) {
            $query->whereNull('id_kegiatan');
        }
        if ($this->hasJenisPresensiCol()) {
            $query->where(function ($q) {
                $q->whereNull('jenis_presensi')
                  ->orWhere('jenis_presensi', '')
                  ->orWhere('jenis_presensi', 'harian');
            });
        }
        return $query;
    }

    /**
     * Catat log presensi kegiatan/rapat/PST ke tabel presensis dengan kolom id_kegiatan & jenis_presensi
     * (anti-duplikat per id_kegiatan, terpisah penuh dari presensi harian kantor).
     */
    private function insertActivityPresensiLog(User $user, ?int $idKegiatan, string $jenisPresensi, string $ketDinas, string $nowSql): void
    {
        try {
            $hasIdCol = $this->hasIdKegiatanCol();
            $hasJenisCol = $this->hasJenisPresensiCol();
            $dateStr = substr($nowSql, 0, 10);

            if ($hasIdCol) {
                $dupQ = DB::table('presensis')
                    ->where('niplama', $user->niplama)
                    ->whereDate('created_at', $dateStr);
                if ($hasJenisCol) {
                    $dupQ->where('jenis_presensi', $jenisPresensi);
                }
                if ($idKegiatan !== null) {
                    $dupQ->where('id_kegiatan', $idKegiatan);
                }
                if ($dupQ->exists()) {
                    return;
                }
            }

            $payload = [
                'niplama'    => $user->niplama,
                'status'     => 1,
                'ket_dinas'  => $ketDinas,
                'created_at' => $nowSql,
            ];
            if ($hasIdCol) {
                $payload['id_kegiatan'] = $idKegiatan;
            }
            if ($hasJenisCol) {
                $payload['jenis_presensi'] = $jenisPresensi;
            }

            DB::table('presensis')->insert($payload);
        } catch (\Throwable $e) {
            // abaikan agar tidak menggagalkan presensi utama
        }
    }
    private function getAuthenticatedUser(Request $request)
    {
        $token = $request->bearerToken() ?: $request->header('X-Token') ?: $request->input('token');
        if ($token) {
            $user = User::where('token_id', $token)->first();
            if ($user) return $user;
        }

        if ($request->has('niplama')) {
            return User::where('niplama', $request->niplama)->first();
        }

        return null;
    }

    /**
     * Get attendance status & logs today for user
     */
    public function todayStatus(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi tidak valid atau user tidak ditemukan.'], 401);
        }

        $today = Carbon::now('Asia/Singapore')->format('Y-m-d');

        $allLogs = DB::table('presensis')
            ->where('niplama', $user->niplama)
            ->whereDate('created_at', $today)
            ->orderBy('created_at', 'asc')
            ->get();

        // Pisahkan presensi harian kantor dari presensi kegiatan / rapat / PST
        $harianLogs = $allLogs->filter(function ($l) {
            $hasTask = isset($l->id_kegiatan) && $l->id_kegiatan !== null && (int) $l->id_kegiatan > 0;
            $jenis = strtolower(trim((string) ($l->jenis_presensi ?? 'harian')));
            return !$hasTask && ($jenis === '' || $jenis === 'harian');
        })->values();

        $kegiatanLogs = $allLogs->filter(function ($l) {
            $hasTask = isset($l->id_kegiatan) && $l->id_kegiatan !== null && (int) $l->id_kegiatan > 0;
            $jenis = strtolower(trim((string) ($l->jenis_presensi ?? 'harian')));
            return $hasTask || ($jenis !== '' && $jenis !== 'harian');
        })->values();

        $statusLabels = [
            1 => 'Masuk',
            2 => 'Keluar (Pribadi)',
            3 => 'Kembali',
            4 => 'Pulang',
            5 => 'Keluar (Dinas)',
            6 => 'Cuti',
            7 => 'Tugas Luar'
        ];

        $formatLog = function ($l) use ($statusLabels) {
            $jenis = strtolower(trim((string) ($l->jenis_presensi ?? 'harian'))) ?: 'harian';
            return [
                'id'             => $l->id ?? null,
                'status_id'      => (int) $l->status,
                'status_text'    => $jenis === 'harian'
                    ? ($statusLabels[$l->status] ?? 'Status ' . $l->status)
                    : ('Hadir ' . strtoupper($jenis)),
                'id_kegiatan'    => isset($l->id_kegiatan) ? ($l->id_kegiatan !== null ? (int) $l->id_kegiatan : null) : null,
                'jenis_presensi' => $jenis,
                'ket_dinas'      => $l->ket_dinas,
                'jam'            => Carbon::parse($l->created_at)->format('H:i:s'),
                'created_at'     => $l->created_at
            ];
        };

        $formattedLogs = $harianLogs->map($formatLog);
        $formattedKegiatanLogs = $kegiatanLogs->map($formatLog);

        // Status harian & tombol aksi HANYA dihitung dari log harian kantor (tidak terganggu rapat/PST)
        $latestLog = $harianLogs->last();
        $latestStatus = $latestLog ? (int) $latestLog->status : 0;

        // Determine available actions based on latest daily office status
        $allowedNextStatus = [];
        if ($latestStatus == 0) {
            $allowedNextStatus[] = ['status' => 1, 'label' => 'Presensi Masuk', 'color' => '#FF6B00'];
        } elseif ($latestStatus == 1 || $latestStatus == 3) {
            $allowedNextStatus[] = ['status' => 2, 'label' => 'Keluar (Pribadi)', 'color' => '#E65100'];
            $allowedNextStatus[] = ['status' => 5, 'label' => 'Keluar (Dinas)', 'color' => '#FB8C00'];
            $allowedNextStatus[] = ['status' => 4, 'label' => 'Presensi Pulang', 'color' => '#10B981'];
        } elseif ($latestStatus == 2 || $latestStatus == 5) {
            $allowedNextStatus[] = ['status' => 3, 'label' => 'Kembali Masuk', 'color' => '#FF6B00'];
        } elseif ($latestStatus == 4) {
            // Already checked out for the day
        }

        return response()->json([
            'success' => true,
            'today'   => Carbon::now('Asia/Singapore')->translatedFormat('l, d F Y'),
            'latest_status' => [
                'code'  => $latestStatus,
                'label' => $statusLabels[$latestStatus] ?? 'Belum Hadir',
                'jam'   => $latestLog ? Carbon::parse($latestLog->created_at)->format('H:i') : null,
            ],
            'allowed_actions' => $allowedNextStatus,
            'logs'            => $formattedLogs,
            'kegiatan_logs'   => $formattedKegiatanLogs,
        ]);
    }

    /**
     * Submit attendance via QR scan or status button
     */
    public function submitScan(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi tidak valid atau user tidak ditemukan.'], 401);
        }

        $request->validate([
            'status' => 'required|integer',
            'qr_code' => 'nullable|string',
            'ket_dinas' => 'nullable|string'
        ]);

        $status = (int) $request->status;
        $qrCode = trim($request->input('qr_code') ?: '');
        $ketDinas = $request->input('ket_dinas');

        $timezone = config('app.timezone', 'Asia/Makassar');
        $today = Carbon::now($timezone)->format('Y-m-d');

        // 0. CEK APAKAH QR ADALAH QR NAMETAG PEGAWAI (SIKEREN:PEGAWAI:<nip> / PRESENSI:<nip>:... / /admin/simpati/qr-nametag/<id>)
        $detectedPegawaiRef = null;
        if (!empty($qrCode)) {
            if (preg_match('/^SIKEREN:PEGAWAI:([^:\s]+)$/i', $qrCode, $pm)) {
                $detectedPegawaiRef = trim($pm[1]);
            } elseif (preg_match('/^PRESENSI:([^:\s]+)(?::\d{8})?$/i', $qrCode, $pm)) {
                $detectedPegawaiRef = trim($pm[1]);
            } elseif (preg_match('/\/admin\/simpati\/qr-nametag\/(\d+)/i', $qrCode, $pm)) {
                $detectedPegawaiRef = trim($pm[1]);
            }
        }
        if ($detectedPegawaiRef !== null && !$request->filled('id_kegiatan') && !$request->filled('task_id')) {
            $foundEmp = User::where('niplama', $detectedPegawaiRef)
                ->orWhere('nipbaru', $detectedPegawaiRef)
                ->orWhere('id', is_numeric($detectedPegawaiRef) ? (int)$detectedPegawaiRef : -1)
                ->orWhere('username', $detectedPegawaiRef)
                ->first();
            $empName = $foundEmp ? $foundEmp->nama_lengkap : $detectedPegawaiRef;
            $empNip  = $foundEmp ? ($foundEmp->niplama ?: ($foundEmp->nipbaru ?: '-')) : $detectedPegawaiRef;
            return response()->json([
                'success' => true,
                'type'    => 'pegawai',
                'message' => 'QR Nametag Pegawai teridentifikasi: ' . $empName . ' (NIP: ' . $empNip . '). Untuk presensi rapat, pindai Lembar QR Rapat atau Tiket QR Rapat.',
                'data'    => [
                    'judul'          => $empName,
                    'tempat'         => 'NIP: ' . $empNip,
                    'status'         => 'Teridentifikasi',
                    'waktu_presensi' => Carbon::now($timezone)->format('H:i') . ' WITA',
                ]
            ]);
        }

        // 1. CEK APAKAH QR CODE ADALAH QR KEGIATAN / RAPAT (Semua format resmi Web SIKEREN: ID angka, query param, maupun judul/slug)
        $detectedTaskId = null;
        $detectedTaskSlug = null;
        $verifyTargetNip = null;
        if (!empty($qrCode)) {
            $cleanPath = parse_url($qrCode, PHP_URL_PATH) ?: $qrCode;
            $qrQueryStr = parse_url($qrCode, PHP_URL_QUERY) ?: '';
            $qrQueryParams = [];
            if ($qrQueryStr !== '') {
                parse_str($qrQueryStr, $qrQueryParams);
                if (!empty($qrQueryParams['nip'])) {
                    $verifyTargetNip = trim((string) $qrQueryParams['nip']);
                }
            }

            if (!empty($qrQueryParams['id_kegiatan']) && is_numeric($qrQueryParams['id_kegiatan'])) {
                $detectedTaskId = (int) $qrQueryParams['id_kegiatan'];
            } elseif (!empty($qrQueryParams['task_id']) && is_numeric($qrQueryParams['task_id'])) {
                $detectedTaskId = (int) $qrQueryParams['task_id'];
            } elseif (!empty($qrQueryParams['rapat_id']) && is_numeric($qrQueryParams['rapat_id'])) {
                $detectedTaskId = (int) $qrQueryParams['rapat_id'];
            } elseif (preg_match('/(?:scan-qr|daftarhadir|daftarkegiatan|detail_kegiatan|qrcode|tiket-qr|cetak-qr|verifikasi-kehadiran)\/([^\/?#]+)/i', $cleanPath, $matches)) {
                $rawRef = urldecode(trim($matches[1]));
                if (is_numeric($rawRef)) {
                    $detectedTaskId = (int) $rawRef;
                } elseif ($rawRef !== '') {
                    $detectedTaskSlug = $rawRef;
                }
            } elseif (preg_match('/(?:SIKEREN:PRESENSI|KEGIATAN|RAPAT):(\d+)/i', $qrCode, $matches)) {
                $detectedTaskId = (int) $matches[1];
            } elseif (is_numeric($qrCode) && strlen($qrCode) <= 6 && !str_starts_with($qrCode, '7400')) {
                $detectedTaskId = (int) $qrCode;
            }
        }
        if ($request->filled('id_kegiatan') && is_numeric($request->id_kegiatan)) {
            $detectedTaskId = (int) $request->id_kegiatan;
        } elseif ($request->filled('task_id') && is_numeric($request->task_id)) {
            $detectedTaskId = (int) $request->task_id;
        }

        if ($detectedTaskId || $detectedTaskSlug) {
            $task = $detectedTaskId
                ? Task::find($detectedTaskId)
                : Task::where('id', $detectedTaskSlug)->orWhere('text', $detectedTaskSlug)->first();
            if ($task) {
                // Jika PJ/Admin memindai QR Tiket Peserta (/verifikasi-kehadiran/{id}?nip=...), catat kehadiran peserta target!
                $targetUser = $user;
                $isVerifyingOther = false;
                if (!empty($verifyTargetNip) && stripos($qrCode, 'verifikasi-kehadiran') !== false) {
                    $candidate = User::where('niplama', $verifyTargetNip)
                        ->orWhere('nipbaru', $verifyTargetNip)
                        ->orWhere('username', $verifyTargetNip)
                        ->first();
                    if ($candidate && (int)$candidate->id !== (int)$user->id) {
                        $targetUser = $candidate;
                        $isVerifyingOther = true;
                    }
                }

                // 1a. Validasi Persetujuan Rapat: QR hanya aktif jika rapat sudah disetujui
                if ($task->isRapatRejected()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Presensi QR ditolak. Rapat "' . $task->text . '" berstatus DITOLAK oleh Pemimpin Rapat.'
                    ], 422);
                }
                if (!$task->isRapatApproved()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Presensi QR belum aktif. Rapat "' . $task->text . '" masih menunggu persetujuan dari Pemimpin Rapat / PJ.'
                    ], 422);
                }

                // 1b. Validasi Ketat Daftar Peserta: HANYA peserta yang dipilih/ditugaskan yang boleh scan QR!
                if (!$task->isInvitedBpsParticipant($targetUser)) {
                    $whoLabelDeny = $isVerifyingOther
                        ? ('Pegawai "' . ($targetUser->nama_lengkap ?: $targetUser->username) . '"')
                        : ('Anda (' . ($targetUser->nama_lengkap ?: $targetUser->username) . ')');
                    return response()->json([
                        'success' => false,
                        'message' => 'Presensi QR ditolak! ' . $whoLabelDeny . ' tidak terdaftar sebagai peserta pada ' . ($task->jenis ?: 'Rapat') . ' "' . $task->text . '". Hanya peserta yang dipilih yang dapat melakukan presensi QR.'
                    ], 403);
                }

                $now = Carbon::now($timezone);
                $nowSql = $now->format('Y-m-d H:i:s');
                $nowDisplay = $now->format('H:i') . ' WITA';
                $cleanName = trim(explode(',', (string)($targetUser->nama_lengkap ?? ''))[0]);

                // Pastikan terdaftar di penugasans & tandai HADIR (100% sinkron dengan Daftar Hadir Web)
                $penugasan = penugasan::where('id_kegiatan', $task->id)
                    ->where(function ($q) use ($targetUser, $cleanName) {
                        if (!empty($targetUser->niplama)) {
                            $q->where('niplama', $targetUser->niplama);
                        }
                        if (!empty($targetUser->nipbaru)) {
                            $q->orWhere('niplama', $targetUser->nipbaru);
                        }
                        if (!empty($targetUser->nama_lengkap)) {
                            $q->orWhere('peserta', 'LIKE', '%' . $targetUser->nama_lengkap . '%');
                        }
                        if (!empty($cleanName) && $cleanName !== $targetUser->nama_lengkap) {
                            $q->orWhere('peserta', 'LIKE', '%' . $cleanName . '%');
                        }
                    })->first();

                if ($penugasan && strcasecmp((string)($penugasan->status_kehadiran ?? ''), 'Hadir') === 0) {
                    $rawWaktu = trim((string)($penugasan->waktu_kehadiran ?? ''));
                    $isCorruptTime = ($rawWaktu === '' || str_starts_with($rawWaktu, '0000-00-00') || str_starts_with($rawWaktu, '-0001'));
                    if ($isCorruptTime) {
                        // Perbaiki otomatis record lama yang sempat tersimpan 0000-00-00
                        $fixTime = (!empty($penugasan->updated_at) && !str_starts_with((string)$penugasan->updated_at, '0000-00-00'))
                            ? Carbon::parse($penugasan->updated_at, $timezone)
                            : $now;
                        $penugasan->waktu_kehadiran = $fixTime->format('Y-m-d H:i:s');
                        $penugasan->save();
                        $waktuLama = $fixTime->format('H:i') . ' WITA';
                    } else {
                        try {
                            $waktuLama = Carbon::parse($rawWaktu, $timezone)->format('H:i') . ' WITA';
                        } catch (\Throwable $e) {
                            $waktuLama = $rawWaktu;
                        }
                    }
                    // Pastikan log di tabel presensis juga sudah tercatat dengan id_kegiatan (anti-duplikat)
                    $jenisLogExisting = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';
                    $this->insertActivityPresensiLog(
                        $targetUser,
                        (int) $task->id,
                        $jenisLogExisting,
                        'Hadir ' . ($task->jenis ?: 'Kegiatan') . ': ' . $task->text,
                        $nowSql
                    );
                    $whoLabel = $isVerifyingOther ? ('Peserta ' . $targetUser->nama_lengkap) : 'Anda';
                    return response()->json([
                        'success' => true,
                        'type'    => 'kegiatan',
                        'message' => $whoLabel . ' sudah tercatat HADIR pada ' . ($task->jenis ?: 'Kegiatan') . ' "' . $task->text . '" (' . $waktuLama . ').',
                        'data'    => [
                            'id'             => $task->id,
                            'id_kegiatan'    => $task->id,
                            'jenis_presensi' => $jenisLogExisting,
                            'judul'          => $task->text,
                            'jenis'          => $task->jenis ?: 'Kegiatan',
                            'tempat'         => $task->tempat ?: 'Kantor BPS Sultra',
                            'status'         => 'Hadir',
                            'waktu_presensi' => $waktuLama
                        ]
                    ]);
                }

                if (!$penugasan) {
                    $penugasan = new penugasan();
                    $penugasan->id_kegiatan = $task->id;
                    $penugasan->niplama     = $targetUser->niplama ?: ($targetUser->nipbaru ?: (string)$targetUser->id);
                    $penugasan->peserta     = $targetUser->nama_lengkap ?: ($targetUser->username ?: 'Pegawai BPS');
                } else {
                    if (empty($penugasan->niplama) || $penugasan->niplama === '-') {
                        $penugasan->niplama = $targetUser->niplama ?: ($targetUser->nipbaru ?: (string)$targetUser->id);
                    }
                    if (empty($penugasan->peserta) || $penugasan->peserta === '-') {
                        $penugasan->peserta = $targetUser->nama_lengkap ?: ($targetUser->username ?: 'Pegawai BPS');
                    }
                }

                // PENTING: kolom penugasans.waktu_kehadiran bertipe MySQL TIMESTAMP -> wajib format Y-m-d H:i:s (bukan "14:45 WITA"!)
                $penugasan->status_kehadiran = 'Hadir';
                $penugasan->waktu_kehadiran  = $nowSql;
                $penugasan->updated_at       = $nowSql;
                $penugasan->save();

                // Catat log presensi di tabel presensis dengan id_kegiatan & jenis_presensi (tidak bentrok dengan presensi harian)
                $jenisLog = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';
                $this->insertActivityPresensiLog(
                    $targetUser,
                    (int) $task->id,
                    $jenisLog,
                    'Hadir ' . ($task->jenis ?: 'Kegiatan') . ': ' . $task->text,
                    $nowSql
                );

                $msgPrefix = $isVerifyingOther
                    ? ('Kehadiran peserta ' . $targetUser->nama_lengkap . ' pada ')
                    : 'Kehadiran pada ';

                return response()->json([
                    'success' => true,
                    'type'    => 'kegiatan',
                    'message' => $msgPrefix . ($task->jenis ?: 'Kegiatan') . ' "' . $task->text . '" berhasil dicatat sebagai HADIR pada pukul ' . $nowDisplay . '!',
                    'data'    => [
                        'id'             => $task->id,
                        'id_kegiatan'    => $task->id,
                        'jenis_presensi' => $jenisLog,
                        'judul'          => $task->text,
                        'jenis'          => $task->jenis ?: 'Kegiatan',
                        'tempat'         => $task->tempat ?: 'Kantor BPS Sultra',
                        'status'         => 'Hadir',
                        'waktu_presensi' => $nowDisplay
                    ]
                ]);
            }
            return response()->json([
                'success' => false,
                'message' => 'Kegiatan / Rapat dengan ID "' . ($detectedTaskId ?: $detectedTaskSlug) . '" tidak ditemukan di server.'
            ], 404);
        }

        // 1B. CEK APAKAH PRESENSI KHUSUS PST (QR PST / parameter jenis_presensi=pst / jadwal_pst_id)
        $reqJenis = strtolower(trim((string) $request->input('jenis_presensi', '')));
        $isPstQr = ($reqJenis === 'pst')
            || $request->filled('jadwal_pst_id')
            || (!empty($qrCode) && (stripos($qrCode, 'SIKERENPST') !== false || stripos($qrCode, 'pst-scan') !== false || stripos($qrCode, 'pst-qr') !== false || preg_match('/^PST[:\-_]/i', $qrCode)));

        if ($isPstQr) {
            $now = Carbon::now($timezone);
            $nowSql = $now->format('Y-m-d H:i:s');
            $nowDisplay = $now->format('H:i') . ' WITA';

            // Ekstrak query param ?qr= & ?pst_id= bila QR berbentuk URL (/pst-scan?qr=...&pst_id=...)
            $qrRawCode = $qrCode;
            $qrParamPstId = null;
            if (!empty($qrCode) && str_contains($qrCode, '?')) {
                $qPart = parse_url($qrCode, PHP_URL_QUERY) ?: '';
                $qArr = [];
                parse_str($qPart, $qArr);
                if (!empty($qArr['qr'])) {
                    $qrRawCode = trim((string) $qArr['qr']);
                }
                if (!empty($qArr['pst_id']) && is_numeric($qArr['pst_id'])) {
                    $qrParamPstId = (int) $qArr['pst_id'];
                }
            }

            $jadwalPstId = $request->filled('jadwal_pst_id')
                ? (int) $request->input('jadwal_pst_id')
                : ($request->filled('pst_id') ? (int) $request->input('pst_id') : null);

            $jadwalPst = null;
            if (Schema::hasTable('jadwal_layanans')) {
                if (class_exists(\App\Support\PstRotationHelper::class)) {
                    $jadwalPst = \App\Support\PstRotationHelper::findUserPstDutyToday($user, $today);
                }

                if (!$jadwalPst && $jadwalPstId) {
                    $cand = \App\JadwalLayanan::where('grup', 'pst')->find($jadwalPstId);
                    if ($cand) {
                        $namaAktifC = !empty($cand->pengganti_nama) ? $cand->pengganti_nama : $cand->nama;
                        $isMine = (!empty($cand->pengganti_user_id) && (int) $cand->pengganti_user_id === (int) $user->id)
                            || (empty($cand->pengganti_nama) && !empty($cand->user_id) && (int) $cand->user_id === (int) $user->id)
                            || (empty($cand->pengganti_nama) && !empty($cand->niplama) && !empty($user->niplama) && trim((string) $cand->niplama) === trim((string) $user->niplama))
                            || (method_exists($user, 'matchesPersonIdentifier') && $user->matchesPersonIdentifier($namaAktifC));
                        if ($isMine) {
                            $jadwalPst = $cand;
                        }
                    }
                }

                if (!$jadwalPst) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Presensi QR PST ditolak! Anda (' . ($user->nama_lengkap ?: $user->username) . ') tidak terdaftar sebagai petugas PST yang bertugas hari ini.'
                    ], 403);
                }

                $jadwalPst->status = 'Hadir';
                if (Schema::hasColumn('jadwal_layanans', 'absen_masuk_at')) {
                    $jadwalPst->absen_masuk_at = $now;
                }
                $ketNotePst = 'Hadir via Scan QR PST' . ($qrRawCode !== '' ? " ({$qrRawCode})" : '') . ' pukul ' . $nowDisplay;
                $jadwalPst->keterangan = !empty($jadwalPst->pengganti_nama)
                    ? ("Digantikan oleh {$jadwalPst->pengganti_nama} • {$ketNotePst}")
                    : $ketNotePst;
                $jadwalPst->save();
                $jadwalPstId = (int) $jadwalPst->id;
            }

            if (empty($jadwalPstId)) {
                $pstTaskToday = Task::where('start_date', $today)
                    ->where(function ($q) {
                        $q->where('jenis_kegiatan', 'Pelayanan Statistik Terpadu (PST)')
                          ->orWhere('text', 'like', '%Pelayanan Statistik Terpadu%')
                          ->orWhere('text', 'like', '%(PST)%');
                    })
                    ->first();
                if ($pstTaskToday) {
                    $jadwalPstId = (int) $pstTaskToday->id;
                }
            }
            if (empty($jadwalPstId) && $qrParamPstId) {
                $jadwalPstId = $qrParamPstId;
            }
            if (empty($jadwalPstId) && $qrRawCode !== '' && Schema::hasTable('kode_qrs')) {
                $qrRecId = DB::table('kode_qrs')->where('kode_qr', $qrRawCode)->value('id');
                if ($qrRecId) {
                    $jadwalPstId = (int) $qrRecId;
                }
            }
            if (empty($jadwalPstId) && Schema::hasTable('jadwal_layanans')) {
                $firstPstTodayId = DB::table('jadwal_layanans')
                    ->where('grup', 'pst')
                    ->where('tanggal', $today)
                    ->orderBy('id', 'asc')
                    ->value('id');
                if ($firstPstTodayId) {
                    $jadwalPstId = (int) $firstPstTodayId;
                }
            }

            $shortQrTag = $qrRawCode !== '' ? Str::limit($qrRawCode, 40, '...') : '';
            $this->insertActivityPresensiLog(
                $user,
                $jadwalPstId,
                'pst',
                'Hadir Petugas PST' . ($jadwalPst ? (' Sesi ' . ($jadwalPst->sesi ?: 1)) : '') . ($shortQrTag !== '' ? " ({$shortQrTag})" : ''),
                $nowSql
            );

            return response()->json([
                'success' => true,
                'type'    => 'pst',
                'message' => 'Kehadiran Petugas PST berhasil dicatat sebagai HADIR pada pukul ' . $nowDisplay . '!',
                'data'    => [
                    'judul'          => 'Presensi Petugas PST' . ($jadwalPst ? (' • Sesi ' . ($jadwalPst->sesi ?: 1)) : ''),
                    'tempat'         => 'Pelayanan Statistik Terpadu BPS Sultra',
                    'id_kegiatan'    => $jadwalPstId,
                    'jenis_presensi' => 'pst',
                    'status'         => 'Hadir',
                    'waktu_presensi' => $nowDisplay,
                ]
            ]);
        }

        // 2. QR DAFTAR HADIR KARYAWAN / PRESENSI KANTOR HARIAN (/absen-kantor?qr=..., hash kode_qrs, BPS7400-...)
        $officeQrCode = $qrCode;
        if (!empty($qrCode) && stripos($qrCode, 'absen-kantor') !== false) {
            $parsedQuery = parse_url($qrCode, PHP_URL_QUERY) ?: '';
            if ($parsedQuery !== '') {
                parse_str($parsedQuery, $oq);
                if (!empty($oq['qr'])) {
                    $officeQrCode = trim((string)$oq['qr']);
                } elseif (!empty($oq['kode_qr'])) {
                    $officeQrCode = trim((string)$oq['kode_qr']);
                }
            }
        }

        // Check if status 1 (Masuk) already recorded today KHUSUS untuk presensi harian (id_kegiatan IS NULL)
        if ($status == 1) {
            $hasMasukQuery = DB::table('presensis')
                ->where('niplama', $user->niplama)
                ->where('status', 1)
                ->whereDate('created_at', $today);
            $this->applyHarianScope($hasMasukQuery);
            $hasMasuk = $hasMasukQuery->first();

            if ($hasMasuk) {
                return response()->json([
                    'success' => false,
                    'type'    => 'kantor',
                    'message' => 'Anda sudah melakukan Presensi Masuk harian hari ini pada pukul ' . Carbon::parse($hasMasuk->created_at, $timezone)->format('H:i') . ' WITA. Silakan pilih status Keluar / Kembali / Pulang.'
                ], 400);
            }
        }

        if ($status == 5 && empty(trim((string)$ketDinas))) {
            return response()->json([
                'success' => false,
                'type'    => 'kantor',
                'message' => 'Keterangan Dinas wajib diisi untuk status Keluar (Dinas).'
            ], 422);
        }

        $now = Carbon::now($timezone);
        $nowSql = $now->format('Y-m-d H:i:s');
        $nowDisplay = $now->format('H:i') . ' WITA';

        // Simpan / sinkronkan kode_qrs sesuai satker/organisasi pegawai agar monitor /qr ikut ter-update
        if (!empty($officeQrCode)) {
            try {
                $qrExists = DB::table('kode_qrs')
                    ->where('kode_qr', $officeQrCode)
                    ->whereDate('created_at', $today)
                    ->first();

                if (!$qrExists) {
                    $userJab = DB::table('users_jabatan')
                        ->where('id_users', $user->id)
                        ->orderBy('id', 'desc')
                        ->first();
                    $kodeSatker = 7400;
                    if ($userJab) {
                        $kodeSatker = ((string)($userJab->id_satker ?? '') === '7400' && !empty($userJab->id_organisasi))
                            ? (int)$userJab->id_organisasi
                            : (int)(($userJab->id_satker ?? '7400') . '0');
                    }
                    DB::table('kode_qrs')->insert([
                        'kode_satker' => $kodeSatker ?: 7400,
                        'kode_qr'     => $officeQrCode,
                        'created_at'  => $nowSql
                    ]);
                }
            } catch (\Throwable $e) {}
        }

        // Insert daily attendance log (id_kegiatan = NULL, jenis_presensi = 'harian') — sinkron dengan /qr, /report, /rekap Website
        $dailyPayload = [
            'niplama'    => $user->niplama,
            'status'     => $status,
            'ket_dinas'  => $ketDinas,
            'created_at' => $nowSql
        ];
        if ($this->hasIdKegiatanCol()) {
            $dailyPayload['id_kegiatan'] = null;
        }
        if ($this->hasJenisPresensiCol()) {
            $dailyPayload['jenis_presensi'] = 'harian';
        }
        DB::table('presensis')->insert($dailyPayload);

        $statusLabels = [
            1 => 'Masuk Kantor',
            2 => 'Keluar (Pribadi)',
            3 => 'Kembali Masuk',
            4 => 'Pulang Kantor',
            5 => 'Keluar (Dinas)'
        ];
        $labelText = $statusLabels[$status] ?? 'Presensi Kantor';

        return response()->json([
            'success' => true,
            'type'    => 'kantor',
            'message' => 'Daftar Hadir Karyawan (' . $labelText . ') berhasil dicatat pada pukul ' . $nowDisplay . '!',
            'data'    => [
                'judul'          => 'Daftar Hadir Karyawan • ' . $labelText,
                'tempat'         => 'BPS Provinsi Sulawesi Tenggara',
                'status'         => $status,
                'status_text'    => $labelText,
                'id_kegiatan'    => null,
                'jenis_presensi' => 'harian',
                'jam'            => $now->format('H:i'),
                'waktu_presensi' => $nowDisplay,
                'created_at'     => $nowSql
            ]
        ]);
    }

    /**
     * Get or generate active QR Code for attendance
     */
    public function getActiveQr(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        $today = Carbon::now('Asia/Singapore')->format('Ymd');
        $todayDate = Carbon::now('Asia/Singapore')->format('Y-m-d');

        // Satker code
        $satker = 7400;

        // Check if today already has active QR
        $latest = DB::table('kode_qrs')
            ->where('kode_satker', $satker)
            ->whereDate('created_at', $todayDate)
            ->latest('id')
            ->first();

        if ($latest) {
            $qrData = $latest->kode_qr;
        } else {
            $qrData = 'BPS7400-' . $today . '-' . Str::random(6);
            DB::table('kode_qrs')->insert([
                'kode_satker' => $satker,
                'kode_qr'     => $qrData,
                'created_at'  => Carbon::now('Asia/Singapore')
            ]);
        }

        // Generate user's personal attendance barcode data
        $userBarcode = 'PRESENSI:' . ($user ? $user->niplama : '340019879') . ':' . $today;

        return response()->json([
            'success' => true,
            'office_qr' => [
                'code'        => $qrData,
                'office_name' => 'BPS Provinsi Sulawesi Tenggara',
                'location'    => 'Jl. Dr. Soetomo No. 1, Kendari',
                'valid_until' => Carbon::now('Asia/Singapore')->endOfDay()->format('H:i')
            ],
            'personal_qr' => [
                'code'        => $userBarcode,
                'niplama'     => $user ? $user->niplama : '',
                'nama'        => $user ? $user->nama_lengkap : ''
            ]
        ]);
    }

    /**
     * User's attendance history
     */
    public function history(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi tidak valid.'], 401);
        }

        $month = $request->input('month', Carbon::now('Asia/Singapore')->format('m'));
        $year  = $request->input('year', Carbon::now('Asia/Singapore')->format('Y'));

        $records = DB::table('presensis')
            ->where('niplama', $user->niplama)
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->orderBy('created_at', 'desc')
            ->get();

        $statusLabels = [
            1 => 'Masuk',
            2 => 'Keluar Pribadi',
            3 => 'Kembali',
            4 => 'Pulang',
            5 => 'Keluar Dinas',
            6 => 'Cuti',
            7 => 'Tugas Luar'
        ];

        // Group by date
        $grouped = [];
        foreach ($records as $r) {
            $date = Carbon::parse($r->created_at)->format('Y-m-d');
            if (!isset($grouped[$date])) {
                $cDate = Carbon::parse($date);
                $grouped[$date] = [
                    'date'         => $date,
                    'tanggal_text' => $cDate->translatedFormat('l, d M Y'),
                    'logs'         => []
                ];
            }
            $jenisRec = strtolower(trim((string) ($r->jenis_presensi ?? 'harian'))) ?: 'harian';
            $grouped[$date]['logs'][] = [
                'status'         => $r->status,
                'status_text'    => $jenisRec === 'harian'
                    ? ($statusLabels[$r->status] ?? 'Status ' . $r->status)
                    : ('Hadir ' . strtoupper($jenisRec)),
                'id_kegiatan'    => isset($r->id_kegiatan) ? ($r->id_kegiatan !== null ? (int) $r->id_kegiatan : null) : null,
                'jenis_presensi' => $jenisRec,
                'jam'            => Carbon::parse($r->created_at)->format('H:i'),
                'ket_dinas'      => $r->ket_dinas
            ];
        }

        $harianRecords = $records->filter(function ($r) {
            $hasTask = isset($r->id_kegiatan) && $r->id_kegiatan !== null && (int) $r->id_kegiatan > 0;
            $jenis = strtolower(trim((string) ($r->jenis_presensi ?? 'harian')));
            return !$hasTask && ($jenis === '' || $jenis === 'harian');
        });
        $kegiatanRecords = $records->reject(function ($r) {
            $hasTask = isset($r->id_kegiatan) && $r->id_kegiatan !== null && (int) $r->id_kegiatan > 0;
            $jenis = strtolower(trim((string) ($r->jenis_presensi ?? 'harian')));
            return !$hasTask && ($jenis === '' || $jenis === 'harian');
        });

        return response()->json([
            'success' => true,
            'summary' => [
                'total_hadir'    => $harianRecords->where('status', 1)->count(),
                'total_dinas'    => $harianRecords->where('status', 5)->count(),
                'total_cuti'     => $harianRecords->where('status', 6)->count(),
                'total_kegiatan' => $kegiatanRecords->count(),
            ],
            'history' => array_values($grouped)
        ]);
    }

    /**
     * Presensi Kehadiran Kegiatan atau Lapor Berhalangan
     * Memungkinkan pegawai mengisi daftar hadir kegiatan atau melapor berhalangan jauh-jauh hari
     */
    public function presensiKehadiranKegiatan(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi tidak valid.'], 401);
        }

        $taskId = $request->input('task_id');
        $status = $request->input('status', 'Hadir'); // 'Hadir' atau 'Berhalangan'
        $alasan = $request->input('alasan');

        if (!$taskId) {
            return response()->json(['success' => false, 'message' => 'ID Kegiatan diperlukan.'], 422);
        }

        $task = Task::find($taskId);
        if (!$task) {
            return response()->json(['success' => false, 'message' => 'Kegiatan tidak ditemukan.'], 404);
        }

        $cleanName = trim(explode(',', (string)($user->nama_lengkap ?? ''))[0]);
        // Cari atau buat record di tabel penugasans
        $penugasan = penugasan::where('id_kegiatan', $task->id)
            ->where(function ($q) use ($user, $cleanName) {
                if (!empty($user->niplama)) {
                    $q->where('niplama', $user->niplama);
                }
                if (!empty($user->nipbaru)) {
                    $q->orWhere('niplama', $user->nipbaru);
                }
                if (!empty($user->nama_lengkap)) {
                    $q->orWhere('peserta', 'like', '%' . $user->nama_lengkap . '%');
                }
                if (!empty($cleanName) && $cleanName !== $user->nama_lengkap) {
                    $q->orWhere('peserta', 'like', '%' . $cleanName . '%');
                }
            })->first();

        if (!$penugasan && !$task->isInvitedBpsParticipant($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak! Anda tidak terdaftar sebagai peserta pada "' . $task->text . '".'
            ], 403);
        }

        if ($status !== 'Berhalangan') {
            if ($task->isRapatRejected()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Presensi ditolak. Rapat "' . $task->text . '" telah ditolak.'
                ], 422);
            }
            if (!$task->isRapatApproved()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Presensi belum aktif. Rapat "' . $task->text . '" masih menunggu persetujuan Pemimpin Rapat / PJ.'
                ], 422);
            }
        }

        if (!$penugasan) {
            $penugasan = new penugasan();
            $penugasan->id_kegiatan = $task->id;
            $penugasan->niplama     = $user->niplama;
            $penugasan->peserta     = $user->nama_lengkap;
        }

        $now = Carbon::now(config('app.timezone', 'Asia/Makassar'));

        if ($status === 'Berhalangan') {
            $penugasan->status_kehadiran = 'Berhalangan';
            $penugasan->keterangan = $alasan ?: 'Berhalangan hadir (memerlukan pengganti)';
            $penugasan->save();

            // Kirim notifikasi aman ke Ketua Tim / Pimpinan (mendukung Laravel standard & legacy notifications)
            try {
                if ($task->pemimpin) {
                    $pemimpinUser = method_exists(User::class, 'findByIdentifier')
                        ? User::findByIdentifier($task->pemimpin)
                        : User::where('nama_lengkap', 'like', '%' . $task->pemimpin . '%')->first();
                    if ($pemimpinUser && class_exists(\App\Support\PstRotationHelper::class)) {
                        \App\Support\PstRotationHelper::insertNotificationRow(
                            $pemimpinUser,
                            (int)$pemimpinUser->id,
                            'App\Notifications\PesertaBerhalanganNotification',
                            [
                                'judul' => "Peserta Berhalangan: {$task->text}",
                                'pesan' => "{$user->nama_lengkap} melaporkan berhalangan hadir pada agenda '{$task->text}' dengan alasan: " . ($alasan ?: 'Tidak dapat hadir') . ".",
                                'url'   => '/daftarkegiatan/' . $task->id,
                            ],
                            'pergantian_peserta'
                        );
                    }
                }
            } catch (\Throwable $e) {}

            return response()->json([
                'success' => true,
                'message' => "Laporan berhalangan pada '{$task->text}' berhasil disimpan. Penyelenggara telah diberi tahu untuk menyiapkan pengganti.",
                'data'    => [
                    'id_kegiatan'      => $task->id,
                    'status_kehadiran' => 'Berhalangan',
                    'keterangan'       => $penugasan->keterangan
                ]
            ]);
        } else {
            // Status Hadir (wajib format Y-m-d H:i:s untuk kolom MySQL TIMESTAMP waktu_kehadiran)
            $nowSql = $now->format('Y-m-d H:i:s');
            $nowDisplay = $now->format('H:i') . ' WITA';
            if (empty($penugasan->niplama) || $penugasan->niplama === '-') {
                $penugasan->niplama = $user->niplama ?: ($user->nipbaru ?: (string)$user->id);
            }
            if (empty($penugasan->peserta) || $penugasan->peserta === '-') {
                $penugasan->peserta = $user->nama_lengkap ?: ($user->username ?: 'Pegawai BPS');
            }
            $penugasan->status_kehadiran = 'Hadir';
            $penugasan->waktu_kehadiran = $nowSql;
            $penugasan->updated_at = $nowSql;
            $penugasan->save();

            // Insert log presensi dengan id_kegiatan & jenis_presensi (terpisah dari presensi harian)
            $jenisLog = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';
            $this->insertActivityPresensiLog(
                $user,
                (int) $task->id,
                $jenisLog,
                'Hadir ' . ($task->jenis ?: 'Kegiatan') . ': ' . $task->text,
                $nowSql
            );

            return response()->json([
                'success' => true,
                'message' => "Kehadiran pada '{$task->text}' berhasil dicatat sebagai HADIR ({$nowDisplay})!",
                'data'    => [
                    'id_kegiatan'      => $task->id,
                    'jenis_presensi'   => $jenisLog,
                    'status_kehadiran' => 'Hadir',
                    'waktu_presensi'   => $nowDisplay
                ]
            ]);
        }
    }

    /**
     * Submit attendance directly for a specific Kegiatan / Rapat
     */
    public function presensiKegiatan(Request $request, $id)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi tidak valid.'], 401);
        }

        $task = Task::find($id);
        if (!$task) {
            return response()->json(['success' => false, 'message' => 'Kegiatan atau rapat tidak ditemukan.'], 404);
        }

        if ($task->isRapatRejected()) {
            return response()->json(['success' => false, 'message' => 'Presensi ditolak. Rapat "' . $task->text . '" telah ditolak.'], 422);
        }
        if (!$task->isRapatApproved()) {
            return response()->json(['success' => false, 'message' => 'Presensi belum aktif. Rapat "' . $task->text . '" masih menunggu persetujuan Pemimpin Rapat / PJ.'], 422);
        }
        if (!$task->isInvitedBpsParticipant($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Presensi QR ditolak! Anda (' . ($user->nama_lengkap ?: $user->username) . ') tidak terdaftar sebagai peserta pada "' . $task->text . '". Hanya peserta yang dipilih yang dapat melakukan presensi.'
            ], 403);
        }

        $now = Carbon::now(config('app.timezone', 'Asia/Makassar'));
        $nowSql = $now->format('Y-m-d H:i:s');
        $nowDisplay = $now->format('H:i') . ' WITA';

        $penugasan = penugasan::where('id_kegiatan', $task->id)
            ->where(function($q) use ($user) {
                $q->where('niplama', $user->niplama)
                  ->orWhere('peserta', $user->nama_lengkap);
            })->first();

        if (!$penugasan) {
            $penugasan = new penugasan();
            $penugasan->id_kegiatan = $task->id;
            $penugasan->niplama     = $user->niplama ?: ($user->nipbaru ?: (string)$user->id);
            $penugasan->peserta     = $user->nama_lengkap ?: ($user->username ?: 'Pegawai BPS');
        }
        $penugasan->status_kehadiran = 'Hadir';
        $penugasan->waktu_kehadiran  = $nowSql;
        $penugasan->updated_at       = $nowSql;
        $penugasan->save();

        // Catat log presensi di tabel presensis dengan id_kegiatan & jenis_presensi (terpisah dari presensi harian)
        $jenisLog = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';
        $this->insertActivityPresensiLog(
            $user,
            (int) $task->id,
            $jenisLog,
            'Hadir ' . ($task->jenis ?: 'Kegiatan') . ': ' . $task->text,
            $nowSql
        );

        return response()->json([
            'success' => true,
            'message' => 'Kehadiran pada ' . $task->jenis . ' "' . $task->text . '" berhasil dicatat sebagai HADIR (' . $nowDisplay . ').',
            'data'    => [
                'id'             => $task->id,
                'id_kegiatan'    => $task->id,
                'jenis_presensi' => $jenisLog,
                'judul'          => $task->text,
                'jenis'          => $task->jenis,
                'tempat'         => $task->tempat,
                'status'         => 'Hadir',
                'waktu_presensi' => $nowDisplay
            ]
        ]);
    }
}
