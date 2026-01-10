<?php

use Illuminate\Support\Facades\Route;
use App\Http\Actions\Transfers\StoreTransferAction;
use App\Http\Actions\Health\HealthQueueAction;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/transfer', StoreTransferAction::class);
});

Route::get('/health/queue', HealthQueueAction::class);


