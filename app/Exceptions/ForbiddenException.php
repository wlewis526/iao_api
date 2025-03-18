<?php
namespace App\Exceptions;

use Exception;
class ForbiddenException extends ApiException
{
    public function __construct($message = "", $code = 0, Exception $previous = null)
    {
        if ($code === 0) {
            $code = 403;
        }
        $this->initApiResponse(self::RESULT_UNAUTHORIZED, $message);
        parent::__construct($this->Status, $code, $previous);
    }
}
