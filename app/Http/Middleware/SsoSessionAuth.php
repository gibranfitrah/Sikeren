<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SsoController;
use App\Support\InternalSsoService;
use App\Support\SsoAuth;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Middleware Autentikasi Berbasis Informasi Return Login SSO (`session('sso_user')`).
 *
 * Setiap kali sesi SSO aktif (`session('sso_user')`) atau request membawa Bearer JWT valid,
 * middleware ini otomatis mengaktifkan identitas user dari array return SSO tersebut
 * tanpa bergantung pada tabel `users`, sehingga seluruh route `auth` bekerja murni dari
 * data sesi return login SSO (setara pengecekan `$this->session->userdata(...)` di CodeIgniter).
 */
class SsoSessionAuth
{
    public function handle($request, Closure $next)
    {
        if (SsoController::isLoggedIn()) {
            $ssoUser = SsoAuth::user();
            if ($ssoUser) {
                Auth::setUser($ssoUser);
            }
        } elseif (!Auth::check()) {
            $authHeader = (string) $request->header('Authorization', '');
            if (preg_match('/^\s*Bearer\s+(.+)\s*$/i', $authHeader, $m)) {
                $jwt = trim($m[1]);
                $claims = InternalSsoService::verifyJwt($jwt);
                if (is_array($claims)) {
                    $ssoData = SsoController::normalizeSsoArray(array_merge($claims, ['token' => $jwt]));
                    $request->session()->put('sso_logged_in', true);
                    $request->session()->put('sso_user', $ssoData);
                    SsoAuth::clearCache();
                    Auth::setUser(SsoAuth::user());
                }
            }
        } else {
            // Pastikan sesi SSO juga sinkron bila login melalui form biasa
            SsoAuth::check();
        }

        return $next($request);
    }
}
