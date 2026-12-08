<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Notification;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        \Carbon\Carbon::setLocale('id');
        setlocale(LC_TIME, 'id_ID.utf8', 'id_ID', 'id', 'indonesian');

        if (app()->environment('production') 
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'bps.go.id'))) {
            URL::forceScheme('https');
        }
    View::composer('*', function ($view) {
        $ssoUser = \App\Support\SsoAuth::data();
        $view->with('ssoUser', !empty($ssoUser) ? $ssoUser : null);

        if (\App\Support\SsoAuth::check()) {
            static $cachedNotifs = null;
            static $cachedCount = null;
            if ($cachedNotifs === null) {
                $user = \App\Support\SsoAuth::user();
                try {
                    if ($user && !empty($user->id)) {
                        $cachedNotifs = $user->unreadNotifications()->latest()->take(15)->get();
                        $cachedCount = $user->unreadNotifications()->count();
                    } else {
                        $cachedNotifs = collect();
                        $cachedCount = 0;
                    }
                } catch (\Throwable $e) {
                    $cachedNotifs = collect();
                    $cachedCount = 0;
                }
            }
            $view->with('notifications', $cachedNotifs);
            $view->with('jumlah_notif', $cachedCount);
        }
    });
}
}