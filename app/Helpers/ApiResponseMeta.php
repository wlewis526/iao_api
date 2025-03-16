<?php

namespace App\Helpers;

use Illuminate\Support\Carbon;

class ApiResponseMeta
{
    use ApiResponseTrait;

    public function __construct($status = '', $code = 0)
    {
        $this->Status = $status;
        $this->setResultCode($code);
        $this->DT = Carbon::now('utc')->format(Carbon::ATOM);
    }
}
