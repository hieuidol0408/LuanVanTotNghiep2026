<?php

/**
 * Khai báo các lệnh Artisan chạy qua dòng lệnh (CLI) / lịch tác vụ định kỳ của hệ thống.
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();
