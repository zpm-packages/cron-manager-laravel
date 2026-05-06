<?php

namespace ZPMPackages\LaravelCronManager\Services;

use Illuminate\Support\Collection;
use RuntimeException;
use ZPMPackages\LaravelCronManager\Contracts\CronCrudService;
use ZPMPackages\LaravelCronManager\Contracts\SystemScheduler;
use ZPMPackages\LaravelCronManager\Data\CronEntryData;
use ZPMPackages\LaravelCronManager\Models\CronEntry;

class DatabaseSyncedCronCrudService implements CronCrudService
{
    public function __construct(private readonly SystemScheduler $systemScheduler)
    {
    }

    public function list(): Collection
    {
        $this->ensureTableExists();

        return CronEntry::query()
            ->orderBy('position')
            ->get()
            ->map(fn (CronEntry $cronEntry): CronEntryData => CronEntryData::fromModel($cronEntry));
    }

    public function create(array $attributes): CronEntryData
    {
        $this->ensureTableExists();

        $cronEntry = CronEntry::query()->create([
            'position' => ((int) CronEntry::query()->max('position')) + 1,
            'schedule' => $attributes['schedule'],
            'command' => $attributes['command'],
            'comment' => $attributes['comment'] ?? null,
        ]);

        $this->syncSystemFromDatabase();

        return CronEntryData::fromModel($cronEntry->fresh());
    }

    public function update(int|string $identifier, array $attributes): CronEntryData
    {
        $this->ensureTableExists();

        $cronEntry = $this->findEntry($identifier);
        $cronEntry->update([
            'schedule' => $attributes['schedule'],
            'command' => $attributes['command'],
            'comment' => $attributes['comment'] ?? null,
        ]);

        $this->syncSystemFromDatabase();

        return CronEntryData::fromModel($cronEntry->fresh());
    }

    public function delete(int|string $identifier): bool
    {
        $this->ensureTableExists();

        $deleted = (bool) $this->findEntry($identifier)->delete();

        $this->reindexPositions();
        $this->syncSystemFromDatabase();

        return $deleted;
    }

    public function syncSystemFromDatabase(): void
    {
        $this->ensureTableExists();

        $this->systemScheduler->clear();

        CronEntry::query()
            ->orderBy('position')
            ->get()
            ->each(fn (CronEntry $cronEntry) => $this->systemScheduler->create($cronEntry->toCronJob()));
    }

    private function findEntry(int|string $identifier): CronEntry
    {
        if (is_int($identifier)) {
            return CronEntry::query()->findOrFail($identifier);
        }

        $id = (int) str($identifier)->after('database:')->value();

        return CronEntry::query()->findOrFail($id);
    }

    private function reindexPositions(): void
    {
        CronEntry::query()
            ->orderBy('position')
            ->get()
            ->values()
            ->each(function (CronEntry $cronEntry, int $index): void {
                $cronEntry->updateQuietly(['position' => $index + 1]);
            });
    }

    private function ensureTableExists(): void
    {
        if (! app('db')->getSchemaBuilder()->hasTable('cron_manager_crons')) {
            throw new RuntimeException('The cron_manager_crons table has not been created. Publish and run the package migration before enabling database sync.');
        }
    }
}