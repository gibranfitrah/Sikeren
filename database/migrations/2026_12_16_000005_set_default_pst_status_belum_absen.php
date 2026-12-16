<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah status awal jadwal petugas PST (yang belum benar-benar melakukan scan QR / presensi)
     * menjadi 'Belum Mengisi Absen', sehingga status 'Hadir' hanya muncul setelah scan QR / konfirmasi.
     */
    public function up(): void
    {
        if (!Schema::hasTable('jadwal_layanans')) {
            return;
        }

        // 1. Semua baris PST yang masih berstatus default lama ('Bertugas', 'Terjadwal', NULL, '') -> 'Belum Mengisi Absen'
        DB::table('jadwal_layanans')
            ->where('grup', 'pst')
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '')
                  ->orWhereIn('status', ['Bertugas', 'Terjadwal']);
            })
            ->update(['status' => 'Belum Mengisi Absen']);

        // 2. Untuk jadwal PST hari ini dan mendatang yang masih berstatus 'Hadir' tapi belum punya absen_masuk_at
        //    dan tidak memiliki log scan QR di tabel presensis -> kembalikan ke 'Belum Mengisi Absen'
        $today = date('Y-m-d');
        $hasAbsenCol = Schema::hasColumn('jadwal_layanans', 'absen_masuk_at');
        $hasPresensiIdCol = Schema::hasTable('presensis') && Schema::hasColumn('presensis', 'id_kegiatan');

        $candQ = DB::table('jadwal_layanans')
            ->where('grup', 'pst')
            ->where('tanggal', '>=', $today)
            ->where('status', 'Hadir');

        if ($hasAbsenCol) {
            $candQ->whereNull('absen_masuk_at');
        }

        $candidates = $candQ->get(['id', 'keterangan']);
        foreach ($candidates as $row) {
            $ket = (string) ($row->keterangan ?? '');
            $hasQrNote = (stripos($ket, 'Scan QR') !== false || stripos($ket, 'via QR') !== false);
            $hasPresensiLog = $hasPresensiIdCol
                ? DB::table('presensis')->where('id_kegiatan', (int) $row->id)->where('jenis_presensi', 'pst')->exists()
                : false;

            if (!$hasQrNote && !$hasPresensiLog) {
                DB::table('jadwal_layanans')
                    ->where('id', $row->id)
                    ->update(['status' => 'Belum Mengisi Absen']);
            }
        }
    }

    public function down(): void
    {
        // Tidak perlu mengembalikan status default lama
    }
};
