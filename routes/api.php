<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')/*->middleware(['auth:sanctum'])*/->group(function(){

    Route::get('readProfile', [ProfileController::class, 'readProfile' ]);
});

/*
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
*/
