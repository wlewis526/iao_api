<?php
namespace App\Services;

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\Chatter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase;
use Kreait\Firebase\Exception\FirebaseException;
use Kreait\Firebase\Exception\Messaging\InvalidMessage;
use Kreait\Firebase\Messaging;

class PushNotiService
{
    /*
     * Convert a string token, a Chatter, or an array or Collection of Chatters or string tokens
     * into always a Collection of string tokens. Filter out empty values.
     */
    protected function sanitizeRecipients($recipients)
    {
        if (is_string($recipients) || $recipients instanceof Chatter) {
            $recipients = collect([$recipients]);
        } else if (is_array($recipients)) {
            $recipients = collect($recipients);
        }
        return $recipients->map(function ($recipient) {
            return ($recipient instanceof Chatter) ? ($recipient->firebase_token ?? null) : ($recipient ?? null);
        })->values();
    }

    public function chatArgs(Chat|null $chat) : array
    {
        if ($chat == null) {
            return [];
        }
        $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
        return [
            "{$chatOrCase}Id" => $chat->id,
            "{$chatOrCase}_id" => $chat->id,
            "{$chatOrCase}_title" => $chat->title,
            "chat_type" => $chat->chat_type,
        ];
    }

    //recipients is either a collection of Chatters or a collection of string firebase_tokens.
    //Tokens may be null and frequently will be.
    public function send($recipients, $title, $body, $notiType, array $args) : object
    {

        /*
        Log::info("Should be sending push notification! TYPE: {$notiType}");
        Log::info("'{$title}' - '{$body}'");
        Log::info(json_encode($args));
        Log::info(json_encode($recipients));
        */

        $tokens = $this->sanitizeRecipients($recipients);
        $nonEmptyTokens = $tokens->filter()->values();

        $counts = (object)[
            'success' => 0,
            'empty' => $tokens->count() - $nonEmptyTokens->count(),
            'exception' => 0,
        ];

        if ($nonEmptyTokens->count() < 1) {
            return $counts;
        }

        $firebase = (new Firebase\Factory)->withServiceAccount(env('FIREBASE_CREDENTIALS'));
        $messaging = $firebase->createMessaging();

        $messageData = [];
        foreach ($args as $k => $v) {
            $messageData[$k] = $v;
        }
        $messageData['type'] = $notiType;

        foreach ($nonEmptyTokens as $i => $firebase_token) {

            $noti = Messaging\Notification::create($title, $body);

            $message = Messaging\CloudMessage::new()->toToken($firebase_token)
                ->withNotification($noti)
                ->withData($messageData)
                    //these configs were copied from NodeJS code in notification.js on the old server.
                    //hopefully the structure is supposed to be the same.
                ->withAndroidConfig([
                        'priority' => 'high',        // force fast delivery on Android
                        'notification' => [ 'tag' => 'ORTHO_FCM' ],
                    ])
                ->withApnsConfig([
                        'headers' => [  'apns-priority' => '10', ],     // force fast delivery on iOS
                        'payload' => [  'aps' => [ 'thread-id' => 'ORTHO_FCM', ],]
                    ])
                ;

            try {
                $messaging->send($message);
                $counts->success++;
            } catch (InvalidMessage $ex) {
                Log::warning("PushNotiService: InvalidMessage exception at index {$i}");
                Log::info($ex->getMessage());
                Log::info(json_encode($recipients));
                //Log::info($ex->getTraceAsString());
                $counts->exception++;
            } catch (FirebaseException $ex) {
                Log::warning("PushNotiService: FirebaseException at index {$i}");
                Log::info($ex->getMessage());
                Log::info(json_encode($recipients));
                //commented out because these are getting spammy. FirebaseExceptions are apparently pretty common.
                //Log::info($ex->getTraceAsString());
                $counts->exception++;
            }catch (\Exception $ex) {
                Log::warning("PushNotiService: General exception at index {$i}");
                Log::info($ex->getMessage());
                Log::info(json_encode($recipients));
                //Log::info($ex->getTraceAsString());
                $counts->exception++;
            }
        }
        //Log::info("PushNotiService send() results : " . json_encode($counts));
        return $counts;
    }

    public function notifyNewMessage(Chat $chat, ChatMessage $message, string|null $messageText = null) : void
    {
        $user_chatter_id = Auth::user()?->chatter?->id ?? 0;
        $recipients = $chat->chatters()->where('chatters.id', '<>', $user_chatter_id)->get();

        if ($chat->is_anonymous && $chat->owner_chatter_id == Auth::user()?->chatter?->id) {
            $notiTitle = "Anonymous";
        } else {
            $notiTitle = Auth::user()->name;
        }
        if ($chat->chat_type != "private") {
            $notiTitle .= " - " . $chat->title;
        }
        if ($chat->chat_type == "case") {
            $this->send(
                recipients: $recipients,
                title: $notiTitle,
                body: $messageText ?? $message->message,
                notiType: "new_case_message",
                args: $this->chatArgs($chat),
            );
        } else {
            $this->send(
                recipients: $recipients,
                title: $notiTitle,
                body: $messageText ?? $message->message,
                notiType: $chat->chat_type == "public" ? "new_public_message" : "new_chat_message",
                args: $this->chatArgs($chat),
            );
        }
    }

    public function notifyUpdateMessage(Chat $chat, ChatMessage $message) : void
    {
        $this->notifyNewMessage($chat, $message);
    }

    public function notifyAttachment(Chat $chat, ChatMessage $message, Attachment $attachment) : void
    {
        $chatter = $message->chatter;
        $showChatterName = $chatter != null && !$chat->is_anonymous;
        $messageText = ($showChatterName ? ($chatter->name . " added an attachment") : "New attachment")
            . " in " . $chat->title;
        $this->notifyNewMessage($chat, $message, $messageText);
    }
}
