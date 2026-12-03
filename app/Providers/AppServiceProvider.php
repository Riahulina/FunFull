<?php

namespace App\Providers;

use App\Models\Setting;
use App\Payments\ManualGateway;
use App\Payments\PaymentGateway;
use App\Services\CartService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CartService::class);

        // Payment gateway aktif (PAYMENT_DRIVER di .env, daftar driver di config/services.php)
        $this->app->singleton(PaymentGateway::class, function ($app) {
            $drivers = config('services.payment.drivers', []);
            $class = $drivers[config('services.payment.driver', 'manual')] ?? ManualGateway::class;
            return $app->make($class);
        });
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // data kecil yang dipakai navbar pelanggan
        View::composer('components.navbar', function ($view) {
            $user = auth()->user();
            $view->with([
                'navCartCount' => app(CartService::class)->count(),
                'navUnread' => $user ? $user->userNotifications()->whereNull('read_at')->count() : 0,
            ]);
        });

        // sidebar seller: badge pesanan yang perlu ditangani
        View::composer('components.dashboard.seller-sidebar', function ($view) {
            $store = auth()->user()?->store;
            $view->with('pendingOrders', $store ? $store->orders()->whereIn('status', ['menunggu', 'diproses'])->count() : 0);
        });

        View::composer(['layouts.app', 'components.footer'], function ($view) {
            static $settings = null;
            try {
                $settings ??= Schema::hasTable('settings') ? Setting::allValues() : Setting::DEFAULTS;
            } catch (\Throwable) {
                $settings = Setting::DEFAULTS;
            }
            $view->with('platform', $settings);
        });
    }
}
