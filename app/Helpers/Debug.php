<?php
namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class Debug
{
    public static function isOn() : bool
    {
        //todo
        return true;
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
