<?php

namespace App\Providers;

use App\Contracts\Actas\ActaVolanteInscriptosProvider;
use App\Contracts\Pagos\MercadoPagoGateway;
use App\Services\Actas\EloquentActaVolanteInscriptosProvider;
use App\Services\Pagos\MercadoPagoSdkGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MercadoPagoGateway::class, MercadoPagoSdkGateway::class);
        $this->app->bind(ActaVolanteInscriptosProvider::class, EloquentActaVolanteInscriptosProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());
    }
}
