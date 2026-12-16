<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => \App\Support\ProgramStageSynchronizer::synchronize())
    ->name('inkubis:synchronize-program-stages')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(fn () => \App\Support\TenantStageTransitionManager::applyDue())
    ->name('inkubis:apply-tenant-stage-transitions')
    ->everyMinute()
    ->withoutOverlapping();
