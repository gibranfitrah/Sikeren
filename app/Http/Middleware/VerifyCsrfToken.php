<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;
use Illuminate\Session\TokenMismatchException;

class VerifyCsrfToken extends Middleware
{
    /**
     * Indicates whether the XSRF-TOKEN cookie should be set on the response.
     *
     * @var bool
     */
    protected $addHttpCookie = true;

    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        'http://127.0.0.1:8000/*',
        'actionlogin',
        '/actionlogin',
        'login',
        'logout',
        'actionlogout',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     *
     * @throws \Illuminate\Session\TokenMismatchException
     */
    public function handle($request, Closure $next)
    {
        // 1. Lewati pengecekan CSRF untuk autentikasi (login, logout, actionlogin) agar tidak pernah error 419
        $path = trim($request->path(), '/');
        if (
            $path === 'actionlogin' ||
            $path === 'login' ||
            $path === 'logout' ||
            $path === 'actionlogout' ||
            str_ends_with($path, 'actionlogin')
        ) {
            return $next($request);
        }

        // 2. Tangani request normal dengan auto-recovery jika token formulir kedaluwarsa
        try {
            return parent::handle($request, $next);
        } catch (TokenMismatchException $e) {
            if ($request->isMethod('get')) {
                return $next($request);
            }

            try {
                if ($request->hasSession()) {
                    $request->session()->regenerateToken();
                }
            } catch (\Throwable $ignored) {
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi formulir telah kedaluwarsa. Silakan refresh dan coba lagi.',
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            return redirect()->back()
                ->withInput($request->except(['password', '_token']))
                ->with('error', 'Sesi keamanan halaman telah diperbarui otomatis. Silakan tekan tombol submit sekali lagi.');
        }
    }
}

