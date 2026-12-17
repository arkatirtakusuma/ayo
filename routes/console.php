<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('ayo:cek-sla')->dailyAt('01:00');
Schedule::command('ayo:rekap-cutoff ' . now()->format('Y'))->yearlyOn(3, 10, '02:00');
Schedule::command('ayo:arsip-notifikasi --days=90')->dailyAt('03:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ayo:cleanup-imports')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->description('Cleanup temp import preview > 1 jam');

Schedule::command('backup:clean')
    ->dailyAt('01:30')
    ->timezone('Asia/Jakarta')
    ->description('Cleanup backup lama sesuai retensi');

Schedule::command('backup:run')
    ->dailyAt('02:30')
    ->timezone('Asia/Jakarta')
    ->description('Backup database harian ke disk lokal');

Schedule::job(new \App\Jobs\SyncSatuDataJob)->weeklyOn(1, '02:00')->timezone('Asia/Jakarta');
Schedule::command('ayo:auto-map-sektoral')->weeklyOn(1, '03:00')->timezone('Asia/Jakarta');