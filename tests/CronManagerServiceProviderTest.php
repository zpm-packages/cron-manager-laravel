<?php

namespace ZPMPackages\LaravelCronManager\Tests;

use ZPMPackages\CronManager\CronJob;
use ZPMPackages\LaravelCronManager\Contracts\CronCrudService;
use ZPMPackages\LaravelCronManager\Contracts\SystemScheduler;
use ZPMPackages\LaravelCronManager\Services\DatabaseSyncedCronCrudService;
use ZPMPackages\LaravelCronManager\Services\SystemCronCrudService;
use ZPMPackages\LaravelCronManager\Tests\Fakes\InMemorySystemScheduler;

class CronManagerServiceProviderTest extends TestCase
{
    public function testDefaultConfigUsesSystemCrudService(): void
    {
        $scheduler = new InMemorySystemScheduler([
            new CronJob('* * * * *', 'php artisan schedule:run', 'Minute task'),
        ]);

        $this->app->instance(SystemScheduler::class, $scheduler);

        $service = $this->app->make(CronCrudService::class);

        $this->assertInstanceOf(SystemCronCrudService::class, $service);
        $this->assertCount(1, $service->list());
        $this->assertSame('system:0', $service->list()->first()->identifier);

        $created = $service->create([
            'schedule' => 'every hour',
            'command' => 'php artisan inspire',
            'comment' => 'Hourly inspire',
        ]);

        $this->assertSame('0 * * * *', $created->schedule);
        $this->assertSame('0 * * * *', $scheduler->list()[1]->getSchedule());
    }

    public function testSyncModeUsesDatabaseCrudServiceAndKeepsSystemInSync(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->artisan('migrate')->run();
        $this->app['config']->set('cron-manager.sync_with_database', true);

        $scheduler = new InMemorySystemScheduler();
        $this->app->instance(SystemScheduler::class, $scheduler);
        $this->app->forgetInstance(CronCrudService::class);

        $service = $this->app->make(CronCrudService::class);

        $this->assertInstanceOf(DatabaseSyncedCronCrudService::class, $service);

        $created = $service->create([
            'schedule' => 'every day',
            'command' => 'php artisan inspire',
            'comment' => 'Daily inspire',
        ]);

        $this->assertSame('database:1', $created->identifier);
        $this->assertSame('0 0 * * *', $created->schedule);
        $this->assertCount(1, $service->list());
        $this->assertCount(1, $scheduler->list());

        $updated = $service->update($created->identifier, [
            'schedule' => 'every hour',
            'command' => 'php artisan schedule:run',
            'comment' => 'Hourly sync',
        ]);

        $this->assertSame('0 * * * *', $updated->schedule);
        $this->assertSame('0 * * * *', $scheduler->list()[0]->getSchedule());

        $this->assertTrue($service->delete($created->identifier));
        $this->assertCount(0, $service->list());
        $this->assertCount(0, $scheduler->list());
    }

    public function testSystemCrudServiceCanHideSystemTasksAndManagedCronJobsViaConfig(): void
    {
        $scheduler = new InMemorySystemScheduler([
            new CronJob('At log on', 'C:\\Windows\\System32\\notepad.exe', 'Imported task', CronJob::SOURCE_SYSTEM_TASK_SCHEDULE),
            new CronJob('* * * * *', 'php artisan schedule:run', 'Managed cron', CronJob::SOURCE_CRON_JOB),
        ]);

        $this->app->instance(SystemScheduler::class, $scheduler);

        /** @var SystemCronCrudService $service */
        $service = $this->app->make(CronCrudService::class);

        $this->app['config']->set('cron-manager.system_page.show_system_task_schedules', false);
        $this->app['config']->set('cron-manager.system_page.show_managed_cron_jobs', true);

        $visibleManagedCrons = $service->list();

        $this->assertCount(1, $visibleManagedCrons);
        $this->assertSame('system:1', $visibleManagedCrons->first()->identifier);
        $this->assertSame('* * * * *', $visibleManagedCrons->first()->schedule);

        $this->app['config']->set('cron-manager.system_page.show_system_task_schedules', true);
        $this->app['config']->set('cron-manager.system_page.show_managed_cron_jobs', false);

        $visibleSystemTasks = $service->list();

        $this->assertCount(1, $visibleSystemTasks);
        $this->assertSame('system:0', $visibleSystemTasks->first()->identifier);
        $this->assertSame('At log on', $visibleSystemTasks->first()->schedule);
    }
}