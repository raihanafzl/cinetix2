<?php

namespace App\Providers;

use App\Services\Midtrans\MidtransSnapGateway;
use App\Services\Midtrans\SnapGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SnapGateway::class, fn () => new MidtransSnapGateway(
            config('services.midtrans.server_key'),
            (bool) config('services.midtrans.is_production'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama hari/bulan mengikuti bahasa aplikasi (mis. "Sab, 5 Des").
        Carbon::setLocale(config('app.locale'));
        CarbonImmutable::setLocale(config('app.locale'));
    }
}
