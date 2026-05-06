<?php

namespace ZPMPackages\LaravelCronManager\Models;

use Illuminate\Database\Eloquent\Model;
use ZPMPackages\CronManager\CronExpressionParser;
use ZPMPackages\CronManager\CronJob;

class CronEntry extends Model
{
    protected $table = 'cron_manager_crons';

    protected $fillable = [
        'position',
        'schedule',
        'command',
        'comment',
    ];

    public function setScheduleAttribute(string $value): void
    {
        $this->attributes['schedule'] = CronExpressionParser::parse($value);
    }

    public function toCronJob(): CronJob
    {
        return new CronJob($this->schedule, $this->command, $this->comment);
    }
}