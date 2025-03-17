<?php

namespace App\Helpers;

use App\Exceptions\ApiException;

trait ApiResponseTrait
{
    const RESULT_SERVER_ERROR = -50;

    const RESULT_CODES = [
        -100 => "invalid request",
        -99 => "general error",
        -98 => "invalid API key",
        -97 => "invalid user credentials",
        -96 => "invalid user pin",

        -50 => "server exception or error",

        -1 => "invalid password or pin", // per the SRD - returned in /login when both password and pin are rejected

        0 => "unknown",

        1 => "success",
        2 => "successful password login",
    ];

    public int $Result = 0;
    public string $Status = "";
    public string $DT = "1970-01-01\T00:00:00";

    public function setApiResponseMeta($otherApiResponseTrait)
    {
        if ($otherApiResponseTrait === null) {
            $otherApiResponseTrait = new ApiResponseMeta(1);
        } else if (is_numeric($otherApiResponseTrait)) {
            $otherApiResponseTrait = new ApiResponseMeta($otherApiResponseTrait);
        }
        $this->Result = $otherApiResponseTrait->Result;
        $this->Status = $otherApiResponseTrait->Status;
        $this->DT = $otherApiResponseTrait->DT;
    }

    protected function setResultCode(int $code) : void
    {
        if (!array_key_exists($code, self::RESULT_CODES)) {
            throw new ApiException("Result code {$code} is not defined.");
        }
        $this->Result = $code;
        if (strlen($this->Status) < 1) {
            $this->Status = self::RESULT_CODES[$code];
        }
    }

    protected function withMeta(array $array) : array
    {
        $out = [
            'Result' => $this->Result,
            'Status' => $this->Status,
            'DT' => $this->DT,
        ];
        foreach ($array as $key => $value) {
            $out[$key] = $value;
        }
        return $out;
    }
}
