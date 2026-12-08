<?php

use App\Services\KpiService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn (): int => app(KpiService::class)->captureWeeklySnapshots())
    ->weekly()
    ->timezone((string) config('app.timezone'))
    ->name('cmi-weekly-snapshots')
    ->withoutOverlapping();
