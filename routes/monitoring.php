<?php

use Appywareltd\Devtools\Http\Controllers\MonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('health', [MonitoringController::class, 'health']);
Route::get('metrics', [MonitoringController::class, 'metrics']);
Route::get('errors', [MonitoringController::class, 'errors']);

// OPTIONS handler for CORS preflight
Route::options('{any}', fn() => response('', 200))->where('any', '.*');