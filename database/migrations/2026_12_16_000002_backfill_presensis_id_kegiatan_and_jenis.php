<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perbaiki data lama pada tabel `presensis` (sebelum kolom `id_kegiatan` & `jenis_presensi` ditambahkan)
     * agar baris bekas presensi Rapat, Kegiatan, dan PST otomatis terisi `id_kegiatan` & `jenis_presensi`
     * yang akurat (bukan `NULL | harian`).
     */
    public function up(): void
    {
        if (!Schema::hasTable('presensis')
            || !Schema::hasColumn('presensis', 'id_kegiatan')
            || !Schema::hasColumn('presensis', 'jenis_presensi')) {
            return;
        }

        // 1. Perbaiki jenis_presensi berdasarkan teks ket_dinas (tanpa membatasi whereNull karena MySQL DEFAULT mengisi 'harian')
        DB::table('presensis')
            ->where(function ($q) {
                $q->where('ket_dinas', 'like', 'Hadir Rapat:%')
                  ->orWhere('ket_dinas', 'like', 'Hadir Rapat %');
            })
            ->update(['jenis_presensi' => 'rapat']);

        DB::table('presensis')
            ->where(function ($q) {
                $q->where('ket_dinas', 'like', 'Hadir Kegiatan:%')
                  ->orWhere('ket_dinas', 'like', 'Hadir Kegiatan %');
            })
            ->update(['jenis_presensi' => 'kegiatan']);

        DB::table('presensis')
            ->where(function ($q) {
                $q->where('ket_dinas', 'like', 'Hadir Petugas PST%')
                  ->orWhere('ket_dinas', 'like', 'Hadir via QR PST%')
                  ->orWhere('ket_dinas', 'like', 'Hadir via Scan QR PST%');
            })
            ->update(['jenis_presensi' => 'pst']);

        // 2. Backfill id_kegiatan untuk baris Rapat & Kegiatan lama yang id_kegiatan-nya masih NULL
        if (Schema::hasTable('tasks')) {
            $tasks = DB::table('tasks')->select('id', 'text', 'jenis', 'start_date')->orderByDesc('id')->get();
            $taskMapExact = [];
            foreach ($tasks as $t) {
                $key = strtolower(trim((string) ($t->text ?? '')));
                if ($key !== '' && !isset($taskMapExact[$key])) {
                    $taskMapExact[$key] = (int) $t->id;
                }
            }

            $rows = DB::table('presensis')
                ->whereNull('id_kegiatan')
                ->whereIn('jenis_presensi', ['rapat', 'kegiatan'])
                ->get(['id', 'niplama', 'ket_dinas', 'created_at']);

            foreach ($rows as $r) {
                $ket = trim((string) ($r->ket_dinas ?? ''));
                $title = '';
                if (preg_match('/^Hadir\s+(?:Rapat|Kegiatan)\s*:\s*(.+)$/i', $ket, $m)) {
                    $title = trim($m[1]);
                }

                $matchedTaskId = null;
                if ($title !== '') {
                    $lowTitle = strtolower($title);
                    if (isset($taskMapExact[$lowTitle])) {
                        $matchedTaskId = $taskMapExact[$lowTitle];
                    } else {
                        foreach ($tasks as $t) {
                            $tLow = strtolower(trim((string) ($t->text ?? '')));
                            if ($tLow !== '' && (str_contains($tLow, $lowTitle) || str_contains($lowTitle, $tLow))) {
                                $matchedTaskId = (int) $t->id;
                                break;
                            }
                        }
                    }
                }

                // Fallback via penugasans berdasarkan niplama & tanggal presensi
                if (!$matchedTaskId && !empty($r->niplama) && Schema::hasTable('penugasans')) {
                    $dateStr = !empty($r->created_at) ? substr((string) $r->created_at, 0, 10) : null;
                    $penQ = DB::table('penugasans')->where('niplama', $r->niplama);
                    if ($dateStr) {
                        $penQ->whereDate('waktu_kehadiran', $dateStr);
                    }
                    $penId = $penQ->orderByDesc('id')->value('id_kegiatan');
                    if ($penId && is_numeric($penId)) {
                        $matchedTaskId = (int) $penId;
                    }
                }

                if ($matchedTaskId) {
                    DB::table('presensis')->where('id', $r->id)->update(['id_kegiatan' => $matchedTaskId]);
                }
            }
        }

        // 3. Backfill id_kegiatan untuk baris PST lama yang id_kegiatan-nya masih NULL
        if (Schema::hasTable('jadwal_layanans')) {
            $pstNullRows = DB::table('presensis')
                ->whereNull('id_kegiatan')
                ->where('jenis_presensi', 'pst')
                ->get(['id', 'niplama', 'created_at']);

            foreach ($pstNullRows as $pr) {
                $dateStr = !empty($pr->created_at) ? substr((string) $pr->created_at, 0, 10) : date('Y-m-d');
                $matchedId = null;
                if (!empty($pr->niplama)) {
                    $matchedId = DB::table('jadwal_layanans')
                        ->where('grup', 'pst')
                        ->where('tanggal', $dateStr)
                        ->where('niplama', $pr->niplama)
                        ->value('id');
                }
                if (!$matchedId) {
                    $matchedId = DB::table('jadwal_layanans')
                        ->where('grup', 'pst')
                        ->where('tanggal', $dateStr)
                        ->orderBy('id', 'asc')
                        ->value('id');
                }
                if ($matchedId) {
                    DB::table('presensis')->where('id', $pr->id)->update(['id_kegiatan' => (int) $matchedId]);
                }
            }
        }
    }

    public function down(): void
    {
        // Backfill data tidak perlu di-rollback
    }
};
