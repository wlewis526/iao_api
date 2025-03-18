<?php

use App\Exceptions\ApiException;
use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMetaDebug;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {

        //Make sure all Exceptions and PHP errors are json responses in the format expected by the app
        $exceptions->render(function(ApiException $ex, Request $request) {
            return new ApiResponse($ex);
        });
        $exceptions->render(function(\Exception $ex, Request $request) {
            return new ApiResponse(
                new ApiResponseMetaDebug(ApiResponse::RESULT_SERVER_ERROR,
                    "[ " . get_class($ex) . ' ' . $ex->getCode() . " ] " . $ex->getMessage())
            );
        });
        $exceptions->render(function(\Error $ex, Request $request) {
            return new ApiResponse(
                new ApiResponseMetaDebug(ApiResponse::RESULT_SERVER_ERROR,
                    "[ " . get_class($ex) . ' ' . $ex->getCode() . " ] " . $ex->getMessage())
            );
        });

    })->create();
