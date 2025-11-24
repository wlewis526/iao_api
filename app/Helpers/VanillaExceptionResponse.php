<?php
namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class VanillaExceptionResponse extends JsonResponse
{
    public function __construct($exception, $code = null)
    {
        $code = intval($code);
        if ($code < 1) {
            $code = intval($exception->getCode());
        }
        if ($code < 1) {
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

    public static function isVanilla(Request $request) : bool
    {
        return (str_contains($request->fullUrl(), DIRECTORY_SEPARATOR . "chatsrv" . DIRECTORY_SEPARATOR));
    }
}
