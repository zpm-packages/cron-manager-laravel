<?php

namespace ZPMPackages\LaravelCronManager\Support;

use ZPMPackages\CronManager\CronJob;
use ZPMPackages\CronManager\CronManager;
use ZPMPackages\LaravelCronManager\Contracts\SystemScheduler;

class PhpCronManagerSystemScheduler implements SystemScheduler
{
    public function __construct(private readonly CronManager $cronManager)
    {
    }

    public function list(): array
    {
        return $this->cronManager->listCrons();
    }

    public function create(CronJob $cronJob): bool
    {
        return $this->cronManager->addCron($cronJob);
    }

    public function update(int $index, CronJob $cronJob): bool
    {
        return $this->cronManager->updateCron($index, $cronJob);
    }

    public function delete(int $index): bool
    {
        return $this->cronManager->removeCron($index);
    }

    public function clear(): bool
    {
        return $this->cronManager->removeAllCrons();
    }
}