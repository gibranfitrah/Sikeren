<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\InfoPentingHelper;
use App\User;
use Illuminate\Http\Request;

class InfoPentingApiController extends Controller
{
    private function getAuthenticatedUser(Request $request): ?User
    {
        $token = $request->bearerToken() ?: $request->header('X-Token') ?: $request->input('token');
        if ($token) {
            $user = User::where('token_id', $token)->first();
            if ($user) {
                return $user;
            }
        }

        if ($request->filled('niplama')) {
            $user = User::where('niplama', $request->niplama)->first();
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    /**
     * GET /api/v1/info-penting
     */
    public function index(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login tidak valid. Silakan login kembali.',
            ], 401);
        }

        $limit = max(1, min(30, (int) $request->input('limit', 15)));

        return response()->json([
            'success'           => true,
            'can_post'          => InfoPentingHelper::canPost($user),
            'poster_role_label' => InfoPentingHelper::posterRoleLabel($user),
            'items'             => InfoPentingHelper::list($limit, $user),
        ]);
    }

    /**
     * POST /api/v1/info-penting
     */
    public function store(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login tidak valid. Silakan login kembali.',
            ], 401);
        }

        if (!InfoPentingHelper::canPost($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk memposting Blast Info Penting.',
            ], 403);
        }

        $judul = trim((string) $request->input('judul', ''));
        $isi = trim((string) $request->input('isi', ''));
        if ($judul === '' || $isi === '') {
            return response()->json([
                'success' => false,
                'message' => 'Judul dan isi informasi penting wajib diisi.',
            ], 422);
        }

        $created = InfoPentingHelper::create([
            'judul'     => $judul,
            'isi'       => $isi,
            'kategori'  => $request->input('kategori', 'Penting'),
            'is_pinned' => (bool) $request->input('is_pinned', false),
        ], $user);

        return response()->json([
            'success' => true,
            'message' => 'Info penting berhasil diposting dan disiarkan ke seluruh pegawai!',
            'item'    => $created,
        ], 201);
    }

    /**
     * DELETE /api/v1/info-penting/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login tidak valid.',
            ], 401);
        }

        $ok = InfoPentingHelper::delete((int) $id, $user);
        if (!$ok) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus info penting (tidak ditemukan atau bukan hak akses Anda).',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Info penting berhasil dihapus.',
        ]);
    }
}
