<?php

namespace App\Http\Controllers;

use App\PakaianDinas;
use App\HariBesar;
use App\Support\DressCodeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PakaianDinasController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function authorizeSdm()
    {
        $user = \App\Support\SsoAuth::user();
        if (!$user) {
            abort(401);
        }
        $allowed = \App\Support\SimpatiRoles::canManageSdm($user);
        if (!$allowed) {
            abort(403, 'Akses ditolak: Pengelolaan Pakaian Dinas & Hari Besar hanya untuk Super Admin dan Admin SDM.');
        }
        return $user;
    }

    /**
     * Tampilkan halaman pengelolaan pakaian dinas dan kalender hari besar
     */
    public function index(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!\App\Support\SimpatiRoles::canManageSdm($user)) {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak: Pengelolaan Pakaian Dinas & Hari Besar khusus untuk Super Admin dan Admin SDM.');
        }

        $tab = $request->query('tab', 'pakaian');

        $pakaianList = PakaianDinas::orderByRaw('CASE WHEN hari_kode IS NULL THEN 99 ELSE hari_kode END ASC')->get();
        $hariBesarList = HariBesar::orderBy('tanggal_format', 'asc')->get();

        return view('admin.pakaian_dinas.index', compact('pakaianList', 'hariBesarList', 'tab'));
    }

    /**
     * Simpan pakaian dinas baru (Baju Adat, Pakaian Khusus, dll)
     */
    public function storePakaian(Request $request)
    {
        $this->authorizeSdm();
        try {
            $hariKode = null;
            if ($request->input('kategori') === 'harian' && $request->filled('hari_kode')) {
                $hariKode = (int) $request->input('hari_kode');
            }

            PakaianDinas::create([
                'hari_kode'   => $hariKode,
                'nama_hari'   => $request->input('nama_hari', 'Pakaian Baru'),
                'kategori'    => $request->input('kategori', 'khusus'),
                'atasan'      => $request->input('atasan', 'Atasan Seragam'),
                'bawahan'     => $request->input('bawahan', 'Celana Hitam'),
                'deskripsi'   => $request->input('deskripsi'),
                'logo'        => $request->input('logo', 'bps'),
                'color_hex'   => $request->input('color_hex', '#1e3a8a'),
                'badge_class' => $request->input('badge_class', 'bg-blue-900 text-white'),
                'is_aktif'    => $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data pakaian dinas berhasil ditambahkan.', 'redirect' => route('admin.pakaian.index', ['tab' => 'pakaian'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('success', 'Data pakaian dinas berhasil ditambahkan.');
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menambahkan pakaian: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', 'Gagal menambahkan pakaian: ' . $e->getMessage());
        }
    }

    /**
     * Update data pakaian dinas
     */
    public function updatePakaian(Request $request, $id)
    {
        $this->authorizeSdm();
        try {
            $p = PakaianDinas::find($id);
            if (!$p) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => "Data pakaian dinas #{$id} tidak ditemukan."], 404);
                }
                return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', "Data pakaian dinas #{$id} tidak ditemukan.");
            }

            $hariKode = null;
            if ($request->input('kategori') === 'harian' && $request->filled('hari_kode')) {
                $hariKode = (int) $request->input('hari_kode');
            }

            $p->hari_kode   = $hariKode;
            $p->nama_hari   = $request->input('nama_hari', $p->nama_hari);
            $p->kategori    = $request->input('kategori', $p->kategori);
            $p->atasan      = $request->input('atasan', $p->atasan);
            $p->bawahan     = $request->input('bawahan', $p->bawahan);
            $p->deskripsi   = $request->input('deskripsi', $p->deskripsi);
            $p->logo        = $request->input('logo', $p->logo ?: 'bps');
            $p->color_hex   = $request->input('color_hex', $p->color_hex ?: '#1e3a8a');
            $p->badge_class = $request->input('badge_class', $p->badge_class);
            $p->is_aktif    = $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true;
            $p->save();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data pakaian dinas berhasil diperbarui.', 'redirect' => route('admin.pakaian.index', ['tab' => 'pakaian'])]);
            }
            if ($request->filled('redirect_to')) {
                return redirect($request->input('redirect_to'))->with('success', 'Data pakaian dinas berhasil diperbarui.');
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('success', 'Data pakaian dinas berhasil diperbarui.');
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui pakaian: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', 'Gagal memperbarui pakaian: ' . $e->getMessage());
        }
    }

    /**
     * Hapus pakaian dinas
     */
    public function destroyPakaian($id)
    {
        $this->authorizeSdm();
        try {
            $p = PakaianDinas::find($id);
            if ($p) {
                $p->delete();
            }
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Pakaian dinas berhasil dihapus.', 'redirect' => route('admin.pakaian.index', ['tab' => 'pakaian'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('success', 'Pakaian dinas berhasil dihapus.');
        } catch (\Throwable $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus pakaian: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', 'Gagal menghapus pakaian: ' . $e->getMessage());
        }
    }

    /**
     * Simpan Hari Besar baru (Misal: Sumpah Pemuda, HUT RI, dll)
     */
    public function storeHariBesar(Request $request)
    {
        $this->authorizeSdm();
        try {
            $isMonthly17 = $request->has('is_recurring_monthly') || $request->input('is_recurring_monthly') === '1' || $request->input('is_recurring_monthly') === true;
            $isYearly = $request->has('is_recurring_yearly') || $request->input('is_recurring_yearly') === '1' || $request->input('is_recurring_yearly') === true;
            $datePicker = $request->input('tanggal_picker');
            $tanggalFormat = $request->input('tanggal_format');

            if ($isMonthly17) {
                $tanggalFormat = 'tanggal_17';
            } elseif (!empty($datePicker)) {
                try {
                    $cDate = \Carbon\Carbon::parse($datePicker);
                    $tanggalFormat = $isYearly ? $cDate->format('m-d') : $cDate->format('Y-m-d');
                } catch (\Throwable $e) {
                    $tanggalFormat = substr(trim($datePicker), 0, 10);
                }
            } elseif (empty($tanggalFormat)) {
                $tanggalFormat = \Carbon\Carbon::now('Asia/Makassar')->format('m-d');
            }

            $tanggalFormat = substr(trim($tanggalFormat), 0, 10);

            HariBesar::create([
                'nama_peringatan'      => $request->input('nama_peringatan', 'Hari Peringatan'),
                'tanggal_format'       => $tanggalFormat,
                'is_recurring_monthly' => (bool)$isMonthly17,
                'jenis_pakaian'        => $request->input('jenis_pakaian', 'Baju Batik KORPRI'),
                'logo'                 => $request->input('logo', 'korpri'),
                'keterangan'           => $request->input('keterangan'),
                'is_aktif'             => $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Peringatan Hari Besar berhasil ditambahkan.', 'redirect' => route('admin.pakaian.index', ['tab' => 'hari_besar'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('success', 'Peringatan Hari Besar berhasil ditambahkan.');
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menambahkan Hari Besar: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', 'Gagal menambahkan Hari Besar: ' . $e->getMessage());
        }
    }

    /**
     * Update data Hari Besar
     */
    public function updateHariBesar(Request $request, $id)
    {
        $this->authorizeSdm();
        try {
            $hb = HariBesar::find($id);
            if (!$hb) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => "Data Hari Besar #{$id} tidak ditemukan."], 404);
                }
                return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', "Data Hari Besar #{$id} tidak ditemukan.");
            }

            $isMonthly17 = $request->has('is_recurring_monthly') || $request->input('is_recurring_monthly') === '1' || $request->input('is_recurring_monthly') === true;
            $isYearly = $request->has('is_recurring_yearly') || $request->input('is_recurring_yearly') === '1' || $request->input('is_recurring_yearly') === true;
            $datePicker = $request->input('tanggal_picker');
            $tanggalFormat = $request->input('tanggal_format');

            if ($isMonthly17) {
                $tanggalFormat = 'tanggal_17';
            } elseif (!empty($datePicker)) {
                try {
                    $cDate = \Carbon\Carbon::parse($datePicker);
                    $tanggalFormat = $isYearly ? $cDate->format('m-d') : $cDate->format('Y-m-d');
                } catch (\Throwable $e) {
                    $tanggalFormat = substr(trim($datePicker), 0, 10);
                }
            } elseif (empty($tanggalFormat)) {
                $tanggalFormat = $hb->tanggal_format;
            }

            $tanggalFormat = substr(trim($tanggalFormat), 0, 10);

            $hb->nama_peringatan      = $request->input('nama_peringatan', $hb->nama_peringatan);
            $hb->tanggal_format       = $tanggalFormat;
            $hb->is_recurring_monthly = (bool)$isMonthly17;
            $hb->jenis_pakaian        = $request->input('jenis_pakaian', $hb->jenis_pakaian);
            $hb->logo                 = $request->input('logo', $hb->logo ?: 'korpri');
            $hb->keterangan           = $request->input('keterangan', $hb->keterangan);
            $hb->is_aktif             = $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true;
            $hb->save();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data Hari Besar "' . $hb->nama_peringatan . '" berhasil diperbarui.', 'redirect' => route('admin.pakaian.index', ['tab' => 'hari_besar'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('success', 'Data Hari Besar "' . $hb->nama_peringatan . '" berhasil diperbarui.');
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui Hari Besar: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', 'Gagal memperbarui Hari Besar: ' . $e->getMessage());
        }
    }

    /**
     * Hapus Hari Besar
     */
    public function destroyHariBesar($id)
    {
        $this->authorizeSdm();
        try {
            $hb = HariBesar::find($id);
            if ($hb) {
                $hb->delete();
            }
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Hari Besar berhasil dihapus.', 'redirect' => route('admin.pakaian.index', ['tab' => 'hari_besar'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('success', 'Hari Besar berhasil dihapus.');
        } catch (\Throwable $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus Hari Besar: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', 'Gagal menghapus Hari Besar: ' . $e->getMessage());
        }
    }
}
