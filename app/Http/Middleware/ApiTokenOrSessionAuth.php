<?php

namespace App\Http\Middleware;

use App\Support\SsoAuth;
use App\User;
use Closure;
use Illuminate\Http\Request;

/**
 * Middleware pengaman endpoint API mutasi (POST/PUT/PATCH/DELETE).
 * Mengizinkan akses hanya jika salah satu terpenuhi:
 * 1. Header X-Api-Key / X-Starla-Key / Bearer sesuai SIKEREN_API_KEY atau STARLA_API_KEY di .env
 * 2. Bearer token / header X-Token valid milik user terdaftar (users.token_id)
 * 3. Session login web SIKEREN / SSO aktif
 */
class ApiTokenOrSessionAuth
{
    public function handle(Request $request, Closure $next)
    {
        // 1. Cek API Key internal / STARLA dari .env (bila dikonfigurasi)
        $configuredKeys = array_filter([
            trim((string) config('app.sikeren_api_key', env('SIKEREN_API_KEY', ''))),
            trim((string) config('app.starla_api_key', env('STARLA_API_KEY', ''))),
        ], fn ($k) => $k !== '');

        $providedKey = trim((string) (
            $request->header('X-Api-Key')
            ?: $request->header('X-Starla-Key')
            ?: $request->query('api_key', '')
        ));
        $bearer = trim((string) ($request->bearerToken() ?: $request->header('X-Token', '')));

        if (!empty($configuredKeys)) {
            foreach ($configuredKeys as $secret) {
                if ($providedKey !== '' && hash_equals($secret, $providedKey)) {
                    return $next($request);
                }
                if ($bearer !== '' && hash_equals($secret, $bearer)) {
                    return $next($request);
                }
            }
        }

        // 2. Cek Bearer Token / X-Token milik user aplikasi (users.token_id)
        $token = $bearer ?: trim((string) $request->input('token', ''));
        if ($token !== '') {
            $user = User::where('token_id', $token)->first();
            if ($user) {
                $request->attributes->set('api_user', $user);
                return $next($request);
            }
        }

        // 3. Cek session web aktif (untuk panggilan internal dari halaman browser SIKEREN)
        if (SsoAuth::user() !== null) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Akses ditolak. Sertakan Bearer Token atau X-Api-Key yang valid.',
        ], 401);
    }
}
