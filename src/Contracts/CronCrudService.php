<?php

namespace ZPMPackages\LaravelCronManager\Contracts;

use Illuminate\Support\Collection;
use ZPMPackages\LaravelCronManager\Data\CronEntryData;

interface CronCrudService
{
    /**
     * @return Collection<int, CronEntryData>
     */
    public function list(): Collection;

    /**
     * @param array{schedule:string,command:string,comment?:?string} $attributes
     */
    public function create(array $attributes): CronEntryData;

    /**
     * @param int|string $identifier
     * @param array{schedule:string,command:string,comment?:?string} $attributes
     */
    public function update(int|string $identifier, array $attributes): CronEntryData;

    public function delete(int|string $identifier): bool;
}