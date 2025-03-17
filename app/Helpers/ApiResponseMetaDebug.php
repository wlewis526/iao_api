<?php
namespace App\Helpers;

class ApiResponseMetaDebug extends ApiResponseMeta
{
    public function __construct($code = 0, $status = '')
    {
        parent::__construct($code, Debug::isOn() ? $status : '');
    }
}
