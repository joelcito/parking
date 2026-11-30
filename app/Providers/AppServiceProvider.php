<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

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
        View::composer('layouts.app', function (BladeView $view): void {
            $view->with('navigation', config('parqueo.navigation'));
            $view->with('module', $view->getData()['module'] ?? request()->route('module', ''));
        });
    }
}
