<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule daily CSV export for all active dynamic tables
Schedule::command('export:dynamic-tables --cleanup')
    ->daily()
    ->at('00:00')
    ->timezone('Asia/Jakarta')
    ->onSuccess(function () {
        \Log::info('Daily CSV export completed successfully');
    })
    ->onFailure(function () {
        \Log::error('Daily CSV export failed');
    });
