<?php

namespace ZPMPackages\LaravelCronManager\Contracts;

use ZPMPackages\CronManager\CronJob;

interface SystemScheduler
{
    /**
     * @return array<int, CronJob>
     */
    public function list(): array;

    public function create(CronJob $cronJob): bool;

    public function update(int $index, CronJob $cronJob): bool;

    public function delete(int $index): bool;

    public function clear(): bool;
}