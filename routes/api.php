<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ChatterController;
use App\Http\Controllers\ContinuingEdController;
use App\Http\Controllers\IaoLoginController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UploadController;
use App\Http\Middleware\LoggedInMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function() {

    $httpMethods = ['GET', 'POST', 'PATCH', 'PUT'];

    //Route::match($httpMethods, 'debug-log', [TestController::class, 'debugLog']);

    Route::match($httpMethods, 'login',      [ IaoLoginController::class, 'login']);
    Route::match($httpMethods, 'setLogin',   [ IaoLoginController::class, 'setLogin']);

    //readMembDir is used on Find A Dentist so it can't require login
    Route::match($httpMethods, 'readMembDir',        [ MemberController::class, 'readMembDir' ]);
    Route::match($httpMethods, 'findADentist',  [ MemberController::class, 'findADentist' ]);

    Route::match($httpMethods, 'readCurrIJO',   [ JournalController::class, 'readCurrIJO' ]);


    Route::group(['middleware' => [ LoggedInMiddleware::class ]], function () use ($httpMethods) {

        Route::match($httpMethods, 'logout',             [ IaoLoginController::class, 'logout' ]);
        Route::match($httpMethods, 'cancelMembership',   [ IaoLoginController::class, 'cancelMembership' ]);

        Route::match($httpMethods, 'readProfile',        [ ProfileController::class,      'readProfile' ]);
        Route::match($httpMethods, 'setProfile',         [ ProfileController::class,      'setProfile' ]);

        Route::match($httpMethods, 'readTransHist',      [ TransactionController::class,  'readTransHist' ]);

        Route::match($httpMethods, 'readCEHist',         [ ContinuingEdController::class, 'readCEHist' ]);
        Route::match($httpMethods, 'submitCE',           [ ContinuingEdController::class, 'submitCE' ]);

        Route::match($httpMethods, 'readJournalRange',   [ JournalController::class, 'readJournalRange' ]);
        Route::match($httpMethods, 'searchJournalRange', [ JournalController::class, 'searchJournalRange' ]);
    });
});

Route::prefix('chatsrv')->group(function() {

    Route::post('guest/referral', [ChatController::class, 'createGuestReferral']);

    Route::group(['middleware' => [ LoggedInMiddleware::class ]], function () {

        Route::prefix('user')->group(function () {
                //yes these are supposed to be POST
            Route::post('getUser', [ChatterController::class, 'getCurrent']);
            Route::post('getUserByEmail', [ChatterController::class, 'getByEmail']);
            Route::post('upsertUser', [ChatterController::class, 'upsert']);
            Route::put('{id}', [ChatterController::class, 'update']);
        });

        Route::prefix('chat')->group(function () {
            Route::get('user/{user_id}', [ChatController::class, 'getChats']);
                //yes this is supposed to be a POST
            Route::post('getChatsByType', [ChatController::class, 'getByType']);
            Route::post('/', [ChatController::class, 'create']);
            Route::post('add-member', [ChatController::class, 'addChatter']);
            Route::post('add-members', [ChatController::class, 'setChattersByEmail']);
                //yes chat is doubled up here, /chat/chat/{id}
            Route::delete('chat/{id}', [ChatController::class, 'delete']);
            Route::delete('{chat_id}/user/{chatter_id}', [ChatController::class, 'removeChatter']);

                //yes chat is doubled up here, /chat/chat/{chat_id}/messages
            Route::get('chat/{chat_id}/messages', [ChatMessageController::class, 'index']);
            Route::post('chat/{chat_id}/messages', [ChatMessageController::class, 'create']);
            Route::post('chat/{chat_id}/with-attachments', [ChatMessageController::class, 'createWithAttachments']);
            Route::post('message/{message_id}/attachments', [ChatMessageController::class, 'uploadAttachment']);
            Route::delete('chat/{chat_id}/messages/{message_id}', [ChatMessageController::class, 'delete']);

            Route::put('{chat_id}/first-message', [ChatMessageController::class, 'updateSpecialFirstMessage']);
        });

            //things that aren't duplicated for the frontend's benefit are marked with a *
        Route::prefix('case')->group(function () {
            Route::get('user/{user_id}', [ChatController::class, 'getCases']); // *not dupe
            Route::post('/', [ChatController::class, 'createCase']); // *not dupe
            Route::post('add-member', [ChatController::class, 'addChatter']);
            Route::post('add-members', [ChatController::class, 'setChattersByEmail']);
                //yes case is doubled up here, /case/case/{id}
            Route::delete('case/{id}', [ChatController::class, 'delete']);

                //yes case is doubled up here, /case/case/{chat_id}/messages
            Route::get('case/{chat_id}/messages', [ChatMessageController::class, 'index']);
            Route::post('case/{chat_id}/messages', [ChatMessageController::class, 'create']);
            Route::post('message/{message_id}/attachments', [ChatMessageController::class, 'uploadAttachment']);
            Route::delete('case/{chat_id}/messages/{message_id}', [ChatMessageController::class, 'delete']);
            //There's no separate case route for removing a chatter, use chat/{chat_id}/user/{chatter_id}

            Route::put('{chat_id}/first-message', [ChatMessageController::class, 'updateSpecialFirstMessage']);
        });

        //Resumable Uploads are currently not used and disabled
        //Route::get('upload/{id}', [UploadController::class, 'show']);
        //Route::post('upload', [UploadController::class, 'create']);
        //Route::put('upload/{id}/chunk', [UploadController::class, 'uploadChunk']);
    });

});
