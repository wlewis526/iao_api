<?php
namespace App\Services;

use Illuminate\Support\Facades\Log;

class PushNotiService
{
    //recipients is either a collection of Chatters or a collection of string firebase_tokens
    public function send($recipients, $title, $body, array $args) : void
    {
        Log::info("Should be sending push notification!");
        Log::info("'{$title}' - '{$body}'");
        Log::info(json_encode($args));
        Log::info(json_encode($recipients));
    }
}
