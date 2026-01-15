<?php
namespace App\Helpers;

class ApiResponseMetaDebug extends ApiResponseMeta
{
    public function __construct($code = 0, $debugStatus = '', $releaseStatus = '')
    {
        parent::__construct($code, Debug::isOn() ? $debugStatus : $releaseStatus);
    }
}
