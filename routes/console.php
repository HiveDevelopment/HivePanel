<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Console\Scheduling\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

app(Schedule::class)->command('cells:reconcile')
    ->everyFiveMinutes()
    ->withoutOverlapping();

app(Schedule::class)->call(function () {
    \App\Models\CellWrapped::where('enabled', true)->where('next_upload_at', '<=', now())->chunkById(100, function ($entries) {
        foreach ($entries as $entry) {
            if (\App\Models\CellWrapped::whereKey($entry->id)->where('next_upload_at', '<=', now())->update(['next_upload_at' => now()->addHour()])) {
                \App\Jobs\SyncWrappedJob::dispatch($entry->id);
            }
        }
    });
})->name('wrapped:sync')->everyFiveMinutes()->withoutOverlapping();
