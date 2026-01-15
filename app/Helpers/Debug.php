<?php
namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class Debug
{
    public static function isOn() : bool
    {
        return config('APP_DEBUG');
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
