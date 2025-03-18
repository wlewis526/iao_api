<?php
namespace App\Exceptions;

use Exception;
class ValidationException extends ApiException
{
    public function __construct($message = "", $code = 0, Exception $previous = null)
    {
        if ($code === 0) {
            $code = 409;
        }
        $this->initApiResponse(self::RESULT_VALIDATION_ERROR, $message);
        parent::__construct($this->Status, $code, $previous);
    }
}
