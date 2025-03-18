<?php
namespace App\Exceptions;

use App\Helpers\ApiResponseTrait;
use Exception;
class ApiException extends Exception
{
    use ApiResponseTrait;
    public function __construct($message = "", $code = 0, Exception $previous = null)
    {
        $this->initApiResponse(self::RESULT_SERVER_ERROR, $message);
        parent::__construct($this->Status, $code, $previous);
    }
}
