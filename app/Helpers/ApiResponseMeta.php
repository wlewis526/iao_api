<?php

namespace App\Helpers;

use Illuminate\Support\Carbon;

class ApiResponseMeta
{
    use ApiResponseTrait;

    public function __construct($code = 0, $status = '')
    {
        $this->initApiResponse($code, $status);
    }
}
