<?php
 
namespace App;
 
use Illuminate\Database\Eloquent\Model;
 
class Task extends Model
{
    protected $appends = ["open"];

    protected $fillable = [
        'nomor', 'duration', 'surat', 'owners', 'text', 'tim', 'wilayah', 'agenda', 'tempat', 
        'pemimpin', 'notulis', 'start_date', 'date_akhir', 'start_jam', 'end_jam', 'notulen', 
        'jenis', 'status', 'alasan_status', 'parent_id', 'parent', 'jenis_kegiatan', 'status_ruangan', 'status_pemimpin', 
        'surat_id', 'venue_id', 'tim_dokumentasi', 'penanggung_jawab', 'setuju_rapat', 'progress', 
        'notulen_selesai', 'materi_link', 'foto_link', 'jenis_tujuan', 'tujuan', 'sortorder',
        'created_by', 'dibuat_oleh', 'is_jadwal_pimpinan',
        'allow_tamu_eksternal', 'tamu_eksternal_mode'
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subKegiatans()
    {
        return $this->hasMany(SubKegiatan::class, 'task_id');
    }

    public function roomBooking()
    {
        return $this->hasOne(RoomBooking::class, 'task_id');
    }

    public function penugasans()
    {
        return $this->hasMany(\App\penugasan::class, 'id_kegiatan');
    }

    public function getIsPstAttribute()
    {
        return ($this->jenis_kegiatan === 'Pelayanan Statistik Terpadu (PST)' || 
                stripos($this->text ?? '', 'PST') !== false || 
                stripos($this->agenda ?? '', 'PST') !== false);
    }

    public function getPetugasListAttribute()
    {
        $names = $this->penugasans->pluck('peserta')->filter()->unique()->values()->all();
        if (empty($names) && !empty($this->penanggung_jawab)) {
            $names = [$this->penanggung_jawab];
        }
        return $names;
    }

    public function getWilayahListAttribute()
    {
        if (empty($this->wilayah)) {
            return [];
        }
        $decoded = json_decode($this->wilayah, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        return array_filter(array_map('trim', explode(',', $this->wilayah)));
    }

    public function setownersAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['owners'] = json_encode($value);
        } else {
            $this->attributes['owners'] = $value;
        }
    }

    public function getownersAttribute($value)
    {
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        return $value;
    }

    public function getOpenAttribute(){
        return true;
    }

    /**
     * Otomatis sinkronisasi seluruh kegiatan yang sudah melewati tanggal atau jam pelaksanaannya
     * menjadi status 'Selesai' (progress 100%), baik itu kegiatan PST maupun kegiatan tim lainnya.
     */
    public static function updateExpiredKegiatanStatus()
    {
        try {
            // Hindari eksekusi query UPDATE berulang di setiap request (throttle 30 menit)
            if (\Illuminate\Support\Facades\Cache::has('task_expired_status_updated')) {
                return;
            }
            \Illuminate\Support\Facades\Cache::put('task_expired_status_updated', true, now()->addMinutes(30));

            $now = \Carbon\Carbon::now();
            $todayStr = $now->format('Y-m-d');
            $nowTimeStr = $now->format('H:i:s');

            // 1. Seluruh kegiatan dari bulan Januari 2026 sampai akhir September 2026 statusnya selesai semua
            self::where('jenis', 'Kegiatan')
                ->where(function($q) {
                    $q->where('start_date', '<=', '2026-09-30')
                      ->orWhere('date_akhir', '<=', '2026-09-30');
                })
                ->where('status', '!=', 'Selesai')
                ->update(['status' => 'Selesai', 'progress' => 100]);

            // 2. Seluruh kegiatan (bukan Rapat) yang tanggal akhirnya sudah sebelum hari ini (< today)
            self::where('jenis', 'Kegiatan')
                ->where(function($q) use ($todayStr) {
                    $q->where(function($q1) use ($todayStr) {
                        $q1->whereNotNull('date_akhir')->where('date_akhir', '<', $todayStr);
                    })->orWhere(function($q2) use ($todayStr) {
                        $q2->whereNull('date_akhir')->where('start_date', '<', $todayStr);
                    });
                })
                ->where('status', '!=', 'Selesai')
                ->update(['status' => 'Selesai', 'progress' => 100]);

            // 2. Seluruh kegiatan (bukan Rapat) yang berakhir hari ini (= today) dan jam selesainya sudah lewat
            self::where('jenis', 'Kegiatan')
                ->where(function($q) use ($todayStr) {
                    $q->where('date_akhir', $todayStr)
                      ->orWhere(function($q2) use ($todayStr) {
                          $q2->whereNull('date_akhir')->where('start_date', $todayStr);
                      });
                })
                ->whereNotNull('end_jam')
                ->where('end_jam', '<=', $nowTimeStr)
                ->where('status', '!=', 'Selesai')
                ->update(['status' => 'Selesai', 'progress' => 100]);

            // 3. Kegiatan yang berakhir hari ini tanpa end_jam setelah jam kerja kantor (>= 17:00 WITA)
            if ($now->hour >= 17) {
                self::where('jenis', 'Kegiatan')
                    ->where(function($q) use ($todayStr) {
                        $q->where('date_akhir', $todayStr)
                          ->orWhere(function($q2) use ($todayStr) {
                              $q2->whereNull('date_akhir')->where('start_date', $todayStr);
                          });
                    })
                    ->whereNull('end_jam')
                    ->where('status', '!=', 'Selesai')
                    ->update(['status' => 'Selesai', 'progress' => 100]);
            }

            // 4. Sub-kegiatan yang sudah melewati batas waktu (end_date < today)
            \App\SubKegiatan::whereNotNull('end_date')
                ->where('end_date', '<', $todayStr)
                ->where('status', '!=', 'Selesai')
                ->update(['status' => 'Selesai', 'progress' => 100]);

        } catch (\Exception $e) {
            \Log::error('Gagal update status kegiatan lewat tanggal: ' . $e->getMessage());
        }
    }

    /**
     * Cek apakah task ini bertipe Rapat.
     */
    public function isRapatType(): bool
    {
        return strtolower(trim((string) ($this->jenis ?? ''))) === 'rapat';
    }

    /**
     * Cek apakah rapat ditolak oleh Pemimpin Rapat / PJ.
     */
    public function isRapatRejected(): bool
    {
        if (!$this->isRapatType()) {
            return false;
        }
        return ((int) ($this->setuju_rapat ?? 0) === 3)
            || strtolower(trim((string) ($this->status_pemimpin ?? ''))) === 'ditolak';
    }

    /**
     * Cek apakah rapat sudah disetujui sehingga presensi QR aktif.
     * Untuk non-rapat (Kegiatan), otomatis dianggap aktif.
     */
    public function isRapatApproved(): bool
    {
        if (!$this->isRapatType()) {
            return true;
        }
        if ($this->isRapatRejected()) {
            return false;
        }
        return ((int) ($this->setuju_rapat ?? 0) === 1)
            || strtolower(trim((string) ($this->status_pemimpin ?? ''))) === 'disetujui'
            || strtolower(trim((string) ($this->status ?? ''))) === 'selesai';
    }

    /**
     * Cek secara ketat apakah pegawai BPS ini benar-benar terdaftar sebagai peserta / petugas
     * yang dipilih pada rapat/kegiatan ini (tidak boleh pegawai lain yang tidak dipilih).
     */
    public function isInvitedBpsParticipant($user): bool
    {
        if (!$user) {
            return false;
        }

        $nipLama = trim((string) ($user->niplama ?? ''));
        $nipBaru = trim((string) ($user->nipbaru ?? ''));
        $username = strtolower(trim((string) ($user->username ?? '')));
        $nama = trim((string) ($user->nama_lengkap ?? ''));
        $normNama = $nama !== '' ? User::normalizePersonName($nama) : '';

        $matchesToken = function (?string $raw) use ($user, $nipLama, $nipBaru, $username, $nama, $normNama): bool {
            $val = trim((string) $raw);
            if ($val === '' || $val === '-' || strtoupper($val) === 'EKSTERNAL') {
                return false;
            }
            if ($user instanceof User && method_exists($user, 'matchesPersonIdentifier') && $user->matchesPersonIdentifier($val)) {
                return true;
            }
            if ($nipLama !== '' && $nipLama !== '-' && strcasecmp($val, $nipLama) === 0) {
                return true;
            }
            if ($nipBaru !== '' && $nipBaru !== '-' && strcasecmp($val, $nipBaru) === 0) {
                return true;
            }
            if ($username !== '' && strcasecmp($val, $username) === 0) {
                return true;
            }
            if ($nama !== '' && strcasecmp($val, $nama) === 0) {
                return true;
            }
            if ($normNama !== '' && User::normalizePersonName($val) === $normNama) {
                return true;
            }
            return false;
        };

        // 1. Cek di tabel penugasans (hanya baris internal BPS, bukan tamu eksternal)
        $rows = \App\penugasan::where('id_kegiatan', $this->id)->get(['niplama', 'peserta', 'keterangan']);
        foreach ($rows as $row) {
            $rNip = trim((string) ($row->niplama ?? ''));
            $rKet = (string) ($row->keterangan ?? '');
            $isTamuRow = ($rNip === 'EKSTERNAL' || str_contains($rKet, 'Tamu Eksternal') || str_contains($rKet, 'Instansi:'));
            if ($isTamuRow) {
                continue;
            }
            if ($matchesToken($rNip) || $matchesToken($row->peserta ?? null)) {
                return true;
            }
        }

        // 2. Cek di kolom tasks.owners (peserta yang dicentang saat buat rapat/kegiatan)
        $rawOwners = $this->owners;
        $ownerList = [];
        if (is_array($rawOwners)) {
            $ownerList = $rawOwners;
        } elseif (is_string($rawOwners) && trim($rawOwners) !== '') {
            $decoded = json_decode($rawOwners, true);
            $ownerList = is_array($decoded) ? $decoded : preg_split('/[,;\n]+/', $rawOwners);
        }
        foreach ($ownerList as $own) {
            if ($matchesToken((string) $own)) {
                return true;
            }
        }

        // 3. Cek petugas resmi rapat yang ditunjuk di form (Notulis, Tim Dokumentasi, Pemimpin, PJ)
        foreach ([$this->notulis ?? null, $this->tim_dokumentasi ?? null, $this->pemimpin ?? null, $this->penanggung_jawab ?? null] as $roleField) {
            if (empty($roleField)) {
                continue;
            }
            if ($matchesToken((string) $roleField)) {
                return true;
            }
            foreach (preg_split('/[;\n]+/', (string) $roleField) as $part) {
                if ($matchesToken($part)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Cek apakah rapat/kegiatan ini mengundang/mengizinkan tamu dari luar kantor/instansi.
     */
    public function allowsExternalGuests(): bool
    {
        if (!empty($this->allow_tamu_eksternal)) {
            return true;
        }

        // Otomatis izinkan jika sudah ada baris tamu eksternal yang didaftarkan pada rapat ini
        return \App\penugasan::where('id_kegiatan', $this->id)
            ->where(function ($q) {
                $q->where('niplama', 'EKSTERNAL')
                  ->orWhere('keterangan', 'like', '%Tamu Eksternal%')
                  ->orWhere('keterangan', 'like', '%Instansi:%');
            })
            ->exists();
    }

    /**
     * Cek apakah presensi tamu luar dibatasi ketat hanya untuk nama tamu luar yang sudah didaftarkan.
     */
    public function isStrictExternalList(): bool
    {
        if (!$this->allowsExternalGuests()) {
            return false;
        }
        $mode = strtolower(trim((string) ($this->tamu_eksternal_mode ?? 'open')));
        if ($mode !== 'list') {
            return false;
        }
        return $this->getInvitedExternalGuests()->isNotEmpty();
    }

    /**
     * Ambil daftar tamu eksternal/luar instansi yang didaftarkan untuk rapat ini.
     */
    public function getInvitedExternalGuests()
    {
        $rows = \App\penugasan::where('id_kegiatan', $this->id)
            ->where(function ($q) {
                $q->where('niplama', 'EKSTERNAL')
                  ->orWhere('keterangan', 'like', '%Tamu Eksternal%')
                  ->orWhere('keterangan', 'like', '%Instansi:%');
            })
            ->orderBy('id', 'asc')
            ->get();

        return $rows->map(function ($p) {
            $ket = (string) ($p->keterangan ?? '');
            $instansi = '';
            $jabatan = '';
            $noWa = '';
            if (preg_match('/Instansi:\s*([^|]+)/i', $ket, $m)) {
                $instansi = trim($m[1]);
            }
            if (preg_match('/Jabatan:\s*([^|]+)/i', $ket, $m)) {
                $jabatan = trim($m[1]);
            }
            if (preg_match('/No\s*WA:\s*([^|]+)/i', $ket, $m)) {
                $noWa = trim($m[1]);
            }
            $nipVal = trim((string) ($p->niplama ?? ''));
            if (strtoupper($nipVal) === 'EKSTERNAL' || $nipVal === '-') {
                $nipVal = '';
            }
            return (object) [
                'id'               => $p->id,
                'nama'             => trim((string) ($p->peserta ?? '')),
                'nip'              => $nipVal,
                'instansi'         => $instansi,
                'jabatan'          => $jabatan,
                'no_wa'            => $noWa,
                'status_kehadiran' => \App\Http\Controllers\LihatKegiatanController::normalizeAttendanceStatus($p->status_kehadiran ?? null),
            ];
        })->filter(fn ($g) => $g->nama !== '')->values();
    }
}