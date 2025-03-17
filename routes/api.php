<?php

use App\Http\Controllers\IaoLoginController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\LoggedInMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function() {

    Route::match(['PUT', 'POST'], 'login',      [IaoLoginController::class, 'login']);
    Route::match(['PUT', 'POST'], 'setLogin',   [IaoLoginController::class, 'setLogin']);

    Route::group(['middleware' => [LoggedInMiddleware::class]], function () {

        Route::get('readProfile', [ProfileController::class, 'readProfile' ]);
    });
});
