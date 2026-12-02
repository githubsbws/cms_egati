<?php

namespace App\Providers;

use App\Helpers\Audit;
use App\Helpers\PermissionHelper;
use App\Models\Language;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // @canmenu($menuId) ... @endcanmenu — ซ่อน/แสดง block ตามสิทธิ์เมนู admin
        // ของ user ที่ login อยู่ (ดู App\Helpers\PermissionHelper)
        Blade::if('canmenu', function (int|string $menuId) {
            return PermissionHelper::canMenu($menuId);
        });

        // Audit log of the back office: sign in, failed sign in (the e-mail typed, never the password) and sign out
        Event::listen(Login::class, fn (Login $event) => Audit::auth('login', $event->user));
        Event::listen(Failed::class, fn (Failed $event) => Audit::auth('login_failed', null, (string) ($event->credentials['email'] ?? '')));
        Event::listen(Logout::class, fn (Logout $event) => $event->user ? Audit::auth('logout', $event->user) : null);

        // Front office language dropdown: every web.* view gets the active
        // languages and the current one, without each controller passing them in.
        View::composer('web.layouts.mainlayout', function ($view) {
            $webLanguages = Language::active()->orderBy('sort_order')->get();

            $view->with([
                'webLanguages' => $webLanguages,
                'currentLanguage' => $webLanguages->firstWhere('code', app()->getLocale()),
            ]);
        });
    }
}
