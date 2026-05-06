<?php

namespace ZPMPackages\LaravelCronManager\Data;

use ZPMPackages\CronManager\CronJob;
use ZPMPackages\LaravelCronManager\Models\CronEntry;

class CronEntryData
{
    public function __construct(
        public readonly string $identifier,
        public readonly string $schedule,
        public readonly string $command,
        public readonly ?string $comment,
        public readonly ?int $databaseId,
        public readonly ?int $systemIndex,
    ) {
    }

    public static function fromCronJob(CronJob $cronJob, int $systemIndex): self
    {
        return new self(
            identifier: 'system:' . $systemIndex,
            schedule: $cronJob->getSchedule(),
            command: $cronJob->getCommand(),
            comment: $cronJob->getComment(),
            databaseId: null,
            systemIndex: $systemIndex,
        );
    }

    public static function fromModel(CronEntry $cronEntry): self
    {
        return new self(
            identifier: 'database:' . $cronEntry->getKey(),
            schedule: $cronEntry->schedule,
            command: $cronEntry->command,
            comment: $cronEntry->comment,
            databaseId: $cronEntry->getKey(),
            systemIndex: $cronEntry->position,
        );
    }

    public function toCronJob(): CronJob
    {
        return new CronJob($this->schedule, $this->command, $this->comment);
    }
}