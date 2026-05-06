<?php

namespace ZPMPackages\LaravelCronManager\Services;

use Illuminate\Support\Collection;
use ZPMPackages\CronManager\CronExpressionParser;
use ZPMPackages\CronManager\CronJob;
use ZPMPackages\LaravelCronManager\Contracts\CronCrudService;
use ZPMPackages\LaravelCronManager\Contracts\SystemScheduler;
use ZPMPackages\LaravelCronManager\Data\CronEntryData;

class SystemCronCrudService implements CronCrudService
{
    public function __construct(private readonly SystemScheduler $systemScheduler)
    {
    }

    public function list(): Collection
    {
        return collect($this->systemScheduler->list())
            ->map(fn (CronJob $cronJob, int $index): array => compact('cronJob', 'index'))
            ->filter(fn (array $entry): bool => $this->shouldIncludeCronJob($entry['cronJob']))
            ->map(fn (array $entry): CronEntryData => CronEntryData::fromCronJob($entry['cronJob'], $entry['index']))
            ->values();
    }

    public function create(array $attributes): CronEntryData
    {
        $cronJob = new CronJob(
            CronExpressionParser::parse($attributes['schedule']),
            $attributes['command'],
            $attributes['comment'] ?? null,
        );

        $this->systemScheduler->create($cronJob);

        return $this->listAll()->last();
    }

    public function update(int|string $identifier, array $attributes): CronEntryData
    {
        $index = $this->parseIdentifier($identifier);
        $cronJob = new CronJob(
            CronExpressionParser::parse($attributes['schedule']),
            $attributes['command'],
            $attributes['comment'] ?? null,
        );

        $this->systemScheduler->update($index, $cronJob);

        return $this->listAll()->firstOrFail(fn (CronEntryData $entry): bool => $entry->systemIndex === $index);
    }

    public function delete(int|string $identifier): bool
    {
        return $this->systemScheduler->delete($this->parseIdentifier($identifier));
    }

    private function parseIdentifier(int|string $identifier): int
    {
        if (is_int($identifier)) {
            return $identifier;
        }

        return (int) str($identifier)->after('system:')->value();
    }

    private function listAll(): Collection
    {
        return collect($this->systemScheduler->list())
            ->map(fn (CronJob $cronJob, int $index): CronEntryData => CronEntryData::fromCronJob($cronJob, $index))
            ->values();
    }

    private function shouldIncludeCronJob(CronJob $cronJob): bool
    {
        if ($cronJob->isManagedCronJob()) {
            return (bool) config('cron-manager.system_page.show_managed_cron_jobs', true);
        }

        if ($cronJob->isSystemTaskSchedule()) {
            return (bool) config('cron-manager.system_page.show_system_task_schedules', true);
        }

        return true;
    }
}