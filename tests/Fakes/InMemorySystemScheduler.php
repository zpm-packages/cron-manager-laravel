<?php

namespace ZPMPackages\LaravelCronManager\Tests\Fakes;

use ZPMPackages\CronManager\CronJob;
use ZPMPackages\LaravelCronManager\Contracts\SystemScheduler;

class InMemorySystemScheduler implements SystemScheduler
{
    /**
     * @param array<int, CronJob> $cronJobs
     */
    public function __construct(private array $cronJobs = [])
    {
    }

    public function list(): array
    {
        return array_values($this->cronJobs);
    }

    public function create(CronJob $cronJob): bool
    {
        $this->cronJobs[] = $cronJob;

        return true;
    }

    public function update(int $index, CronJob $cronJob): bool
    {
        $this->cronJobs[$index] = $cronJob;

        return true;
    }

    public function delete(int $index): bool
    {
        unset($this->cronJobs[$index]);
        $this->cronJobs = array_values($this->cronJobs);

        return true;
    }

    public function clear(): bool
    {
        $this->cronJobs = [];

        return true;
    }
}