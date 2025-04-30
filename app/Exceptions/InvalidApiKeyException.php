<?php
namespace App\Exceptions;

use Exception;

class InvalidApiKeyException extends ApiException
{
    public function __construct($message = "", $code = 0, Exception $previous = null)
    {
        if ($code === 0) {
            $code = 403;
        }
        $this->initApiResponse(self::RESULT_INVALID_API_KEY, $message);
        Exception::__construct($this->Status, $code, $previous);
    }
}
