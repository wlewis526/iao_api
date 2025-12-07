<?php

use App\Exceptions\ApiException;
use App\Exceptions\ChatException;
use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMetaDebug;
use App\Helpers\VanillaExceptionResponse;
use App\Http\Requests\Chat\ChatRequest;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
            /*
            if (VanillaExceptionResponse::isVanilla($request)) {
                Log::info("returning VanillaExceptionResponse from ApiException");
                return new VanillaExceptionResponse($ex);
            }
            return new ApiResponse($ex);
            */

            return VanillaExceptionResponse::createIf($request, $ex)
                ?? new ApiResponse($ex);
        });
        $exceptions->render(function(\Exception $ex, Request $request) {
            /*
            if (VanillaExceptionResponse::isVanilla($request)) {
                Log::info("returning VanillaExceptionResponse from Exception - " . get_class($ex) . " (" . $ex->getCode() . ")");
                return new VanillaExceptionResponse($ex);
            }
            return new ApiResponse(
                new ApiResponseMetaDebug(
                    ApiResponse::RESULT_SERVER_ERROR,
                    "[ " . get_class($ex) . ' ' . $ex->getCode() . " ] " . $ex->getMessage()
                )
            );
            */
            return VanillaExceptionResponse::createIf($request, $ex)
                ?? new ApiResponse(
                    new ApiResponseMetaDebug(
                        ApiResponse::RESULT_SERVER_ERROR,
                        "[ " . get_class($ex) . ' ' . $ex->getCode() . " ] " . $ex->getMessage()
                    )
                );
        });
        $exceptions->render(function(\Error $ex, Request $request) {
            /*
            if (VanillaExceptionResponse::isVanilla($request)) {
                Log::info("returning VanillaExceptionResponse from Error");
                return new VanillaExceptionResponse($ex);
            }
            return new ApiResponse(
                new ApiResponseMetaDebug(ApiResponse::RESULT_SERVER_ERROR,
                    "[ " . get_class($ex) . ' ' . $ex->getCode() . " ] " . $ex->getMessage())
            );
            */
            return VanillaExceptionResponse::createIf($request, $ex)
                ?? new ApiResponse(
                    new ApiResponseMetaDebug(
                        ApiResponse::RESULT_SERVER_ERROR,
                        "[ " . get_class($ex) . ' ' . $ex->getCode() . " ] " . $ex->getMessage()
                    )
                );
        });

    })->create();
