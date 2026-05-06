<?php

namespace ZPMPackages\LaravelCronManager;

use Illuminate\Support\ServiceProvider;
use ZPMPackages\CronManager\CronManager;
use ZPMPackages\LaravelCronManager\Contracts\CronCrudService;
use ZPMPackages\LaravelCronManager\Contracts\SystemScheduler;
use ZPMPackages\LaravelCronManager\Services\DatabaseSyncedCronCrudService;
use ZPMPackages\LaravelCronManager\Services\SystemCronCrudService;
use ZPMPackages\LaravelCronManager\Support\PhpCronManagerSystemScheduler;

class CronManagerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/cron-manager.php', 'cron-manager');

        $this->app->singleton(CronManager::class, fn (): CronManager => new CronManager());
        $this->app->singleton(SystemScheduler::class, PhpCronManagerSystemScheduler::class);
        $this->app->singleton(SystemCronCrudService::class);
        $this->app->singleton(DatabaseSyncedCronCrudService::class);
        $this->app->singleton(CronCrudService::class, function ($app): CronCrudService {
            return (bool) $app['config']->get('cron-manager.sync_with_database', false)
                ? $app->make(DatabaseSyncedCronCrudService::class)
                : $app->make(SystemCronCrudService::class);
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/cron-manager.php' => config_path('cron-manager.php'),
        ], 'cron-manager-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/create_cron_manager_crons_table.php' => database_path('migrations/create_cron_manager_crons_table.php'),
        ], 'cron-manager-migrations');
    }
}