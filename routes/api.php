<?php

use Illuminate\Support\Facades\Route;
use App\Http\Actions\Transfers\StoreTransferAction;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/transfer', StoreTransferAction::class);


