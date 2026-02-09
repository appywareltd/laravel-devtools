<?php

use Appywareltd\Devtools\Http\Controllers\DebugController;
use Illuminate\Support\Facades\Route;

// Database Management
Route::get('db/tables', [DebugController::class, 'tables']);
Route::get('db/tables/{table}/schema', [DebugController::class, 'tableSchema']);
Route::get('db/tables/{table}/data', [DebugController::class, 'tableData']);
Route::get('db/tables/{table}/rows/{id}', [DebugController::class, 'getRow']);
Route::post('db/tables/{table}/rows', [DebugController::class, 'insertRow']);
Route::put('db/tables/{table}/rows/{id}', [DebugController::class, 'updateRow']);
Route::match(['put', 'post'], 'db/tables/{table}/rows/{id}', [DebugController::class, 'updateRow']);
Route::delete('db/tables/{table}/rows/{id}', [DebugController::class, 'deleteRow']);
Route::post('db/query', [DebugController::class, 'query']);

// User Management (Login As)
Route::get('users', [DebugController::class, 'users']);
Route::get('login-as/{userId}', [DebugController::class, 'loginAs']);

// Logs
Route::get('logs', [DebugController::class, 'logs']);
Route::get('deployment-log', [DebugController::class, 'deploymentLog']);

// Data Change Tracking
Route::get('data-changes', [DebugController::class, 'dataChanges']);
Route::delete('data-changes', [DebugController::class, 'clearDataChanges']);

// OPTIONS handler for CORS preflight
Route::options('{any}', fn() => response('', 200))->where('any', '.*');