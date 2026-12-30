<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ตั้งเวลา 1 นาที รันคำสั่ง ดึงข้อมูลหลักสูตรจาก Google sheets
Schedule::command('curricula:sync')
    ->everyMinute()
    ->withoutOverlapping(5);