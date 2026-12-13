<?php

namespace App\Providers;

use App\Services\Mikrotik\FakeGateway;
use App\Services\Mikrotik\MikrotikGateway;
use App\Services\Mikrotik\RouterOsGateway;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MikrotikGateway::class, fn () => match (config('mikrotik.driver')) {
            'fake' => new FakeGateway,
            default => new RouterOsGateway((int) config('mikrotik.timeout', 5)),
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
