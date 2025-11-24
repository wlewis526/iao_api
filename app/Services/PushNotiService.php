<?php
namespace App\Services;

use Illuminate\Support\Facades\Log;

class PushNotiService
{
    //recipients is either a collection of Chatters or a collection of string firebase_tokens.
    //Tokens may be null and frequently will be.
    public function send($recipients, $title, $body, $notiType, array $args) : void
    {
        Log::info("Should be sending push notification! TYPE: {$notiType}");
        Log::info("'{$title}' - '{$body}'");
        Log::info(json_encode($args));
        Log::info(json_encode($recipients));
    }
}
