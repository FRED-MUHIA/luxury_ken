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
        $databaseConnection = config('database.default');
        $mysqlDatabase = config('database.connections.mysql.database');

        if (! $this->app->runningUnitTests() && (
            $databaseConnection === 'msql'
            || ($databaseConnection === 'sqlite' && $mysqlDatabase && $mysqlDatabase !== 'laravel')
        )) {
            config(['database.default' => 'mysql']);
        }

        if (config('session.driver') === 'database') {
            config(['session.driver' => 'file']);
        }

        if (config('cache.default') === 'database') {
            config(['cache.default' => 'file']);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
