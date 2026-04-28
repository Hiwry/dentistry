<?php

namespace App\Providers;

use App\Models\Consulta;
use App\Models\Transacao;
use App\Observers\ConsultaObserver;
use App\Observers\TransacaoObserver;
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
        Consulta::observe(ConsultaObserver::class);
        Transacao::observe(TransacaoObserver::class);
    }
}
