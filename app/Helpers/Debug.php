<?php
namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class Debug
{
    public static function isOn() : bool
    {
        //config isn't reliably updated here. Just change it in code
        return false;
    }

    public static function log($message)
    {
        if (self::isOn()) {
            if (!is_string($message)) {
                $message = json_encode($message);
            }
            Log::info($message);
        }
    }
}
