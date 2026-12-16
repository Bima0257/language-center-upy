<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pendaftaran:tandai-kedaluwarsa')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('ujian:selesaikan-kedaluwarsa')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('ujian:kirim-pengingat')
    ->dailyAt('08:00')
    ->withoutOverlapping();

Schedule::command('notifikasi:bersihkan')
    ->daily()
    ->withoutOverlapping();
