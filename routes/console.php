<?php

use App\Models\DocumentExport;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('model:prune', ['--model' => [DocumentExport::class]])
    ->daily()
    ->at('03:00')
    ->timezone('America/Monterrey')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

Schedule::command('vehicles:notify-due-services')
    ->daily()
    ->at('08:00')
    ->timezone('America/Monterrey')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

Schedule::command('vehicles:notify-expiring-documents')
    ->daily()
    ->at('08:00')
    ->timezone('America/Monterrey')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();
