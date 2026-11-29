<?php

namespace App\Providers;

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
        // Contador do item de menu "Categorizar" (lançamentos reais sem categoria).
        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $view->with('pendentesCategorizar', \App\Services\PendentesCategorizacaoService::contar());
        });
    }
}
