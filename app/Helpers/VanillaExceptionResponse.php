<?php
namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException as IllumValidationException;

class VanillaExceptionResponse extends JsonResponse
{
    public function __construct($exception, $code = null)
    {
        if (!self::isValidHttpStatus($code)) {
            $code = intval($exception->getCode());
        }
        //  Illuminate\ValidationException has code 0 when a Request validation fails.
        if (!self::isValidHttpStatus($code) && $exception instanceof IllumValidationException) {
            $code = 409;
        }
        if (!self::isValidHttpStatus($code)) {
            $code = 500;
        }
        $data = [
            'error' => $exception->getMessage(),
        ];
        if (env('APP_DEBUG')) {
            $traceFrom = $exception->previous ?? $exception;
            $data['trace'] = $traceFrom->getTrace();
        }
        parent::__construct($data, $code);
    }

    public static function isValidHttpStatus($code)
    {
        return array_key_exists(intval($code), JsonResponse::$statusTexts);
    }

    public static function isVanilla(Request $request) : bool
    {
        return (str_contains($request->fullUrl(), DIRECTORY_SEPARATOR . "chatsrv" . DIRECTORY_SEPARATOR));
    }

    public static function createIf(Request $request, $exception) : VanillaExceptionResponse|null
    {
        return self::isVanilla($request) ? new self($exception) : null;
    }
}
