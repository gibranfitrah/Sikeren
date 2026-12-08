<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pakaian_dinas')) {
            Schema::create('pakaian_dinas', function (Blueprint $table) {
                $table->id();
                $table->tinyInteger('hari_kode')->nullable()->comment('1=Senin..5=Jumat, null=khusus/adat');
                $table->string('nama_hari', 30)->nullable();
                $table->string('kategori', 30)->default('harian')->comment('harian, hari_besar, adat, khusus');
                $table->string('atasan', 200);
                $table->string('bawahan', 200);
                $table->text('deskripsi')->nullable();
                $table->string('logo', 50)->default('bps')->comment('bps, korpri, batik, olahraga, adat, khusus');
                $table->string('color_hex', 20)->default('#1e3a8a');
                $table->string('badge_class', 100)->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });

            // Seed default data pakaian dinas
            DB::table('pakaian_dinas')->insert([
                [
                    'hari_kode'   => 1,
                    'nama_hari'   => 'Senin',
                    'kategori'    => 'harian',
                    'atasan'      => 'Kemeja Navy',
                    'bawahan'     => 'Celana Cream / Khaki',
                    'deskripsi'   => 'Atasan kemeja navy dan bawahan celana cream/khaki',
                    'logo'        => 'bps',
                    'color_hex'   => '#1e3a8a',
                    'badge_class' => 'bg-blue-900 text-white',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'hari_kode'   => 2,
                    'nama_hari'   => 'Selasa',
                    'kategori'    => 'harian',
                    'atasan'      => 'Kemeja Putih',
                    'bawahan'     => 'Celana Hitam',
                    'deskripsi'   => 'Atasan kemeja putih dan bawahan celana hitam',
                    'logo'        => 'bps',
                    'color_hex'   => '#0f172a',
                    'badge_class' => 'bg-slate-800 text-white',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'hari_kode'   => 3,
                    'nama_hari'   => 'Rabu',
                    'kategori'    => 'harian',
                    'atasan'      => 'Kemeja Orange',
                    'bawahan'     => 'Celana Hitam',
                    'deskripsi'   => 'Atasan kemeja orange ciri khas BPS dan celana hitam',
                    'logo'        => 'bps',
                    'color_hex'   => '#ea580c',
                    'badge_class' => 'bg-orange-600 text-white',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'hari_kode'   => 4,
                    'nama_hari'   => 'Kamis',
                    'kategori'    => 'harian',
                    'atasan'      => 'Batik Nusantara',
                    'bawahan'     => 'Celana Hitam',
                    'deskripsi'   => 'Atasan batik nusantara dan celana hitam',
                    'logo'        => 'batik',
                    'color_hex'   => '#92400e',
                    'badge_class' => 'bg-amber-800 text-white',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'hari_kode'   => 5,
                    'nama_hari'   => 'Jumat',
                    'kategori'    => 'harian',
                    'atasan'      => 'Batik Nusantara (Pagi Olahraga)',
                    'bawahan'     => 'Celana Hitam',
                    'deskripsi'   => 'Pagi 07.30 - 10.00 WITA bebas berolahraga; lanjut batik dan celana hitam',
                    'logo'        => 'olahraga',
                    'color_hex'   => '#047857',
                    'badge_class' => 'bg-emerald-700 text-white',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'hari_kode'   => null,
                    'nama_hari'   => 'Hari KORPRI',
                    'kategori'    => 'hari_besar',
                    'atasan'      => 'Baju Batik KORPRI',
                    'bawahan'     => 'Celana Hitam / Rok Hitam',
                    'deskripsi'   => 'Pakaian seragam resmi Batik KORPRI lengkap dengan peci hitam',
                    'logo'        => 'korpri',
                    'color_hex'   => '#1e3a8a',
                    'badge_class' => 'bg-blue-900 text-yellow-300 border border-yellow-400/40',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'hari_kode'   => null,
                    'nama_hari'   => 'Baju Adat Tradisional',
                    'kategori'    => 'adat',
                    'atasan'      => 'Pakaian Adat Sulawesi Tenggara',
                    'bawahan'     => 'Bawahan Adat Lengkap',
                    'deskripsi'   => 'Pakaian adat daerah Sultra untuk peringatan hari kebudayaan/nasional',
                    'logo'        => 'adat',
                    'color_hex'   => '#7c2d12',
                    'badge_class' => 'bg-amber-900 text-amber-200 border border-amber-600/40',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'hari_kode'   => null,
                    'nama_hari'   => 'Pakaian Khusus / Lapangan',
                    'kategori'    => 'khusus',
                    'atasan'      => 'Kemeja Rompi Sensus / Lapangan',
                    'bawahan'     => 'Celana Lapangan / Hitam',
                    'deskripsi'   => 'Pakaian dinas kegiatan lapangan atau acara khusus BPS',
                    'logo'        => 'khusus',
                    'color_hex'   => '#334155',
                    'badge_class' => 'bg-slate-700 text-slate-200 border border-slate-500/40',
                    'is_aktif'    => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
            ]);
        }

        if (!Schema::hasTable('hari_besars')) {
            Schema::create('hari_besars', function (Blueprint $table) {
                $table->id();
                $table->string('nama_peringatan', 200);
                $table->string('tanggal_format', 10)->comment('MM-DD misal 11-10, atau tanggal_17');
                $table->boolean('is_recurring_monthly')->default(false)->comment('true untuk tanggal 17 setiap bulan');
                $table->string('jenis_pakaian', 100)->default('Baju Batik KORPRI');
                $table->string('logo', 50)->default('korpri');
                $table->text('keterangan')->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });

            // Seed default hari besar
            DB::table('hari_besars')->insert([
                [
                    'nama_peringatan'      => 'Upacara Kesadaran Nasional (Tanggal 17)',
                    'tanggal_format'       => 'tanggal_17',
                    'is_recurring_monthly' => true,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Upacara Kesadaran Nasional setiap tanggal 17, seluruh pegawai wajib berseragam KORPRI lengkap.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Peringatan Hari Pahlawan Nasional',
                    'tanggal_format'       => '11-10',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Peringatan Hari Pahlawan Nasional setiap 10 November.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Peringatan HUT KORPRI',
                    'tanggal_format'       => '11-29',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Hari Ulang Tahun KORPRI setiap 29 November.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'HUT Proklamasi Kemerdekaan RI',
                    'tanggal_format'       => '08-17',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Upacara HUT Kemerdekaan RI 17 Agustus.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Hari Lahir Pancasila',
                    'tanggal_format'       => '06-01',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Peringatan Hari Lahir Pancasila setiap 1 Juni.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Hari Kesaktian Pancasila',
                    'tanggal_format'       => '10-01',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Peringatan Hari Kesaktian Pancasila setiap 1 Oktober.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Hari Sumpah Pemuda',
                    'tanggal_format'       => '10-28',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Peringatan Hari Sumpah Pemuda setiap 28 Oktober.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Hari Kebangkitan Nasional',
                    'tanggal_format'       => '05-20',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Peringatan Hari Kebangkitan Nasional setiap 20 Mei.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Hari Pendidikan Nasional',
                    'tanggal_format'       => '05-02',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'korpri',
                    'keterangan'           => 'Peringatan Hari Pendidikan Nasional setiap 2 Mei.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'nama_peringatan'      => 'Hari Statistik Nasional (HSN)',
                    'tanggal_format'       => '09-26',
                    'is_recurring_monthly' => false,
                    'jenis_pakaian'        => 'Baju Batik KORPRI',
                    'logo'                 => 'bps',
                    'keterangan'           => 'Peringatan Hari Statistik Nasional setiap 26 September.',
                    'is_aktif'             => true,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_besars');
        Schema::dropIfExists('pakaian_dinas');
    }
};
