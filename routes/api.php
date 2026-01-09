<?php

use Illuminate\Support\Facades\Route;
use App\Http\Actions\Transfers\StoreTransferAction;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/transfers', StoreTransferAction::class);
});


