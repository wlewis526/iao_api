<?php

use App\Http\Controllers\ContinuingEdController;
use App\Http\Controllers\IaoLoginController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\LoggedInMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function() {

    $httpMethods = ['GET', 'POST', 'PATCH', 'PUT'];

    //TODO delete me
    Route::get('test', [TestController::class, 'test']);

    Route::match($httpMethods, 'login',      [ IaoLoginController::class, 'login']);
    Route::match($httpMethods, 'setLogin',   [ IaoLoginController::class, 'setLogin']);

    Route::group(['middleware' => [ LoggedInMiddleware::class ]], function () use ($httpMethods) {

        Route::match($httpMethods, 'logout', [ IaoLoginController::class, 'logout' ]);

        Route::match($httpMethods, 'readProfile',   [ ProfileController::class,      'readProfile' ]);
        Route::match($httpMethods, 'setProfile',    [ ProfileController::class,      'setProfile' ]);

        Route::match($httpMethods, 'readTransHist', [ TransactionController::class,  'readTransHist' ]);

        Route::match($httpMethods, 'readCEHist',    [ ContinuingEdController::class, 'readCEHist' ]);
        Route::match($httpMethods, 'submitCE',      [ ContinuingEdController::class, 'submitCE' ]);

        Route::match($httpMethods, 'readMembDir',   [ MemberController::class, 'readMembDir' ]);
        Route::match($httpMethods, 'findADentist',  [ MemberController::class, 'findADentist' ]);

        Route::match($httpMethods, 'readJournalRange',    [ JournalController::class, 'readJournalRange' ]);
        Route::match($httpMethods, 'readCurrIJO',         [ JournalController::class, 'readCurrIJO' ]);
        Route::match($httpMethods, 'searchJournalRange',  [ JournalController::class, 'searchJournalRange' ]);
    });
});
