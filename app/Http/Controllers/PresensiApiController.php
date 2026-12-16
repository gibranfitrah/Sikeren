<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class PresensiApiController extends Controller
{
    /**
     * Filter query builder agar hanya mengambil baris Presensi Harian Kantor
     * (tidak tercampur dengan presensi Rapat / Kegiatan / PST).
     */
    protected function applyHarianScope($query, bool $hasIdKegiatan, bool $hasJenisPresensi)
    {
        if ($hasIdKegiatan) {
            $query->whereNull('presensis.id_kegiatan');
        }
        if ($hasJenisPresensi) {
            $query->where(function ($q) {
                $q->whereNull('presensis.jenis_presensi')
                  ->orWhere('presensis.jenis_presensi', '')
                  ->orWhere('presensis.jenis_presensi', 'harian');
            });
        }
        return $query;
    }

    public function today(Request $request)
    {
        // Set timezone Asia/Singapore (WITA)
        $today = Carbon::now('Asia/Singapore')->format('Y-m-d');
        $hasIdKegiatan = Schema::hasColumn('presensis', 'id_kegiatan');
        $hasJenisPresensi = Schema::hasColumn('presensis', 'jenis_presensi');

        $query = DB::table('presensis')->whereDate('created_at', $today);

        $jenisFilter = strtolower(trim((string) $request->query('jenis_presensi', '')));
        if ($jenisFilter === 'harian') {
            $this->applyHarianScope($query, $hasIdKegiatan, $hasJenisPresensi);
        } elseif ($jenisFilter !== '' && $jenisFilter !== 'all' && $hasJenisPresensi) {
            $query->where('jenis_presensi', $jenisFilter);
        }

        if ($request->filled('id_kegiatan') && $hasIdKegiatan) {
            $query->where('id_kegiatan', (int) $request->query('id_kegiatan'));
        }

        $rows = $query->orderBy('created_at', 'asc')->get();

        return response()->json($rows, 200, [], JSON_UNESCAPED_UNICODE);
    }
    
    public function fullToday()
    {
        // Asia/Singapore timezone (WITA)
        $today = Carbon::now('Asia/Singapore')->format('Y-m-d');
        $hasIdKegiatan = Schema::hasColumn('presensis', 'id_kegiatan');
        $hasJenisPresensi = Schema::hasColumn('presensis', 'jenis_presensi');

        $extraJoinFilter = '';
        if ($hasIdKegiatan) {
            $extraJoinFilter .= ' AND presensis.id_kegiatan IS NULL';
        }
        if ($hasJenisPresensi) {
            $extraJoinFilter .= " AND (presensis.jenis_presensi IS NULL OR presensis.jenis_presensi = '' OR presensis.jenis_presensi = 'harian')";
        }

        // Hanya gabungkan presensi harian kantor agar jam masuk/pulang harian tidak tercampur kegiatan/rapat/PST
        $sql = "
            SELECT 
                users.nama_lengkap AS user_name, 
                users.niplama, 
                presensis.status, 
                presensis.created_at, 
                users_status.id_status, 
                users_jabatan.id_organisasi AS organisasi, 
                users_jabatan.id_users AS id,
                users_jabatan.id_satker AS id_satker 
            FROM users
            JOIN (
                SELECT id_users, MAX(id) AS latest_id 
                FROM users_jabatan 
                GROUP BY id_users
            ) AS latest_users_jabatan 
                ON users.id = latest_users_jabatan.id_users
            JOIN users_jabatan 
                ON latest_users_jabatan.latest_id = users_jabatan.id
            JOIN (
                SELECT id_users, MAX(id) AS latest_status_id 
                FROM users_status 
                GROUP BY id_users
            ) AS latest_users_status 
                ON users.id = latest_users_status.id_users
            JOIN users_status 
                ON latest_users_status.latest_status_id = users_status.id
            LEFT JOIN presensis 
                ON users.niplama = presensis.niplama 
                AND DATE(presensis.created_at) = ?
                {$extraJoinFilter}
            WHERE users_status.id_status IN (1, 2, 3, 4, 31, 32)
            ORDER BY presensis.created_at ASC
        ";

        // Jalankan query dengan binding (aman dari SQL injection)
        $rows = DB::select($sql, [$today]);

        return response()->json($rows);
    }
    
    public function store(Request $request)
    {
        // Validate input
        $request->validate([
            'niplama'        => 'required',
            'status'         => 'required|integer',
            'ket_dinas'      => 'nullable|string',
            'id_kegiatan'    => 'nullable|integer',
            'jenis_presensi' => 'nullable|string|max:30',
        ]);

        $niplama   = $request->niplama;
        $status    = (int) $request->status;
        $ket_dinas = $request->ket_dinas;

        $idKegiatan = $request->filled('id_kegiatan') ? (int) $request->input('id_kegiatan') : null;
        $rawJenis   = strtolower(trim((string) $request->input('jenis_presensi', '')));
        if ($rawJenis === '') {
            $rawJenis = $idKegiatan ? 'kegiatan' : 'harian';
        }
        $isActivityPresensi = ($idKegiatan !== null) || ($rawJenis !== 'harian');

        $today = Carbon::now('Asia/Singapore')->format('Y-m-d');
        $hasIdKegiatan = Schema::hasColumn('presensis', 'id_kegiatan');
        $hasJenisPresensi = Schema::hasColumn('presensis', 'jenis_presensi');

        // 1. JIKA PRESENSI UNTUK KEGIATAN / RAPAT / PST (Terpisah dari Presensi Harian Kantor!)
        // Pegawai yang sudah presensi harian masuk pagi TETAP BISA presensi rapat, PST, atau kegiatan lain.
        if ($isActivityPresensi) {
            if ($hasIdKegiatan && $idKegiatan !== null) {
                $dupQuery = DB::table('presensis')
                    ->where('niplama', $niplama)
                    ->where('id_kegiatan', $idKegiatan)
                    ->whereDate('created_at', $today);
                if ($hasJenisPresensi) {
                    $dupQuery->where('jenis_presensi', $rawJenis);
                }
                if ($dupQuery->exists()) {
                    return response()->json([
                        "success" => false,
                        "message" => "Anda sudah tercatat hadir pada kegiatan ini (ID: {$idKegiatan}) hari ini."
                    ]);
                }
            }

            $created_at = Carbon::now('Asia/Singapore');
            $insertPayload = [
                'niplama'    => $niplama,
                'status'     => $status ?: 1,
                'ket_dinas'  => $ket_dinas,
                'created_at' => $created_at,
            ];
            if ($hasIdKegiatan) {
                $insertPayload['id_kegiatan'] = $idKegiatan;
            }
            if ($hasJenisPresensi) {
                $insertPayload['jenis_presensi'] = $rawJenis;
            }

            DB::table('presensis')->insert($insertPayload);

            return response()->json([
                "success"        => true,
                "message"        => "Presensi {$rawJenis} berhasil disimpan.",
                "id_kegiatan"    => $idKegiatan,
                "jenis_presensi" => $rawJenis,
            ]);
        }

        // 2. PRESENSI HARIAN KANTOR (Hanya cek duplikasi & urutan pada baris presensi harian saja!)
        $status1Query = DB::table('presensis')
            ->where('niplama', $niplama)
            ->where('status', 1)
            ->whereDate('created_at', $today);
        $this->applyHarianScope($status1Query, $hasIdKegiatan, $hasJenisPresensi);
        $status1Exists = $status1Query->exists();

        if ($status1Exists && $status == 1) {
            return response()->json([
                "success" => false,
                "message" => "Cannot insert: niplama already has status 1 for today."
            ]);
        }

        // Check if any daily entry exists today
        $hasTodayQuery = DB::table('presensis')
            ->where('niplama', $niplama)
            ->whereDate('created_at', $today);
        $this->applyHarianScope($hasTodayQuery, $hasIdKegiatan, $hasJenisPresensi);
        $hasTodayEntry = $hasTodayQuery->exists();

        if (!$hasTodayEntry && $status != 1) {
            return response()->json([
                "success" => false,
                "message" => "The first status of the day must be 1."
            ]);
        }

        // Get latest daily status for today
        $latestQuery = DB::table('presensis')
            ->where('niplama', $niplama)
            ->whereDate('created_at', $today);
        $this->applyHarianScope($latestQuery, $hasIdKegiatan, $hasJenisPresensi);
        $latest = $latestQuery->orderByDesc('created_at')->first();

        if ($latest) {
            $latest_status = (int) $latest->status;

            // Prevent consecutive status rules
            if ($latest_status == 2 && $status == 2) {
                return response()->json(["success" => false, "message" => "Cannot insert: status 2 cannot be inserted consecutively."]);
            }

            if ($latest_status == 3 && $status == 3) {
                return response()->json(["success" => false, "message" => "Cannot insert: status 3 cannot be inserted consecutively."]);
            }

            if ($latest_status == 5 && $status == 5) {
                return response()->json(["success" => false, "message" => "Cannot insert: status 5 cannot be inserted consecutively."]);
            }

            // Additional logic identical to your PHP checks
            if (in_array($latest_status, [2, 5]) && $status != 3) {
                return response()->json(["success" => false, "message" => "New status must be 3."]);
            }

            if ($latest_status == 3 && !in_array($status, [2, 5])) {
                return response()->json(["success" => false, "message" => "Status after 3 must be 2 or 5."]);
            }

            if ($latest_status == 1 && !in_array($status, [2, 5])) {
                return response()->json(["success" => false, "message" => "Status after 1 must be 2 or 5."]);
            }
        }

        // Insert new daily record
        $created_at = Carbon::now('Asia/Singapore');
        $insertPayload = [
            'niplama'    => $niplama,
            'status'     => $status,
            'ket_dinas'  => $ket_dinas,
            'created_at' => $created_at,
        ];
        if ($hasIdKegiatan) {
            $insertPayload['id_kegiatan'] = null;
        }
        if ($hasJenisPresensi) {
            $insertPayload['jenis_presensi'] = 'harian';
        }

        DB::table('presensis')->insert($insertPayload);

        return response()->json([
            "success"        => true,
            "message"        => "Data saved successfully",
            "id_kegiatan"    => null,
            "jenis_presensi" => "harian",
        ]);
    }
    
     public function generate(Request $request)
    {
        // Validate request
        $request->validate([
            'kode_satker' => 'required',
            'kode_qr'     => 'required'
        ]);

        $kodeSatker = $request->kode_satker;
        $kodeQrInput = $request->kode_qr;

        // Use today's date as Ymd format
        $currentDate = Carbon::now('Asia/Singapore')->format('Ymd');

        // Hash the kode_qr
        $hashed = hash('sha256', $kodeQrInput);

        // Build final QR code
        $newKodeQr = $hashed . '-' . $currentDate . '-' . $kodeSatker;

        // Check if this QR already exists
        $exists = DB::table('kode_qrs')
            ->where('kode_qr', $newKodeQr)
            ->exists();

        if ($exists) {
            return response()->json([
                "success" => false,
                "message" => "QR Code sudah digunakan"
            ]);
        }

        // Insert new QR code
        DB::table('kode_qrs')->insert([
            'kode_satker' => $kodeSatker,
            'kode_qr'     => $newKodeQr
        ]);

        return response()->json([
            "success" => true,
            "message" => "QR Code Generated Successfully",
            "qr_code" => $newKodeQr
        ]);
    }
    
    public function index_running()
    {
        // Fetch all running text
        $data = DB::table('running_text')->select('text')->get();

        return response()->json($data);
    }
}
