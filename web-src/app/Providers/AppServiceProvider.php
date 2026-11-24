<?php

namespace App\Providers;

use App\Services\MlClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MlClient::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        View::composer('layouts.app', fn ($view) => $view->with('mlHealth', app(MlClient::class)->health()));
    }
}
