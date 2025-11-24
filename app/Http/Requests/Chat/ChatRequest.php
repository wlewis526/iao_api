<?php
namespace App\Http\Requests\Chat;

use App\Exceptions\ChatException;
use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use Illuminate\Support\Facades\Auth;

class ChatRequest extends ChatApiRequest
{
    public function authorize(): bool
    {
        return $this->getChatter() != null;
    }

    public function getChatter()
    {
        return Auth::user()?->chatter;
    }

    //only derived classes with a 'chatId' field should use this
    public function getOwnedChatOrFail($chat_id = false)
    {
        $chat_id = $chat_id === false ? $this->getChatOrCaseId() : $chat_id;
        $chat = Chat::find($chat_id);
        if ($chat == null) {
            throw new ChatException("Chat not found.", 404);
        }
        if ($chat?->owner_chatter_id == null || $chat->owner_chatter_id != $this->getChatter()->id) {
            throw new ChatException("Unauthorized.", 403);
        }
        return $chat;
    }

    public function getParticipatingChatOrFail($chat_id = false)
    {
        $chat = Chat::where('id', $chat_id)->first();
        if ($chat == null) {
            throw new ChatException('Chat not found', 404);
        }
        $participant = $chat->participants()->where('chatter_id', $this->getChatter()->id)->first();
        if ($participant == null) {
            throw new ChatException('Unauthorized', 403);
        }
        return $chat;
    }

    public function getOwnedMessageOrFail($message_id, $in_chat_id = false)
    {
        if ($in_chat_id === false) {
            $message = ChatMessage::find($message_id);
        } else {
            $message = ChatMessage::where('chat_id', $in_chat_id)->where('message_id', $message_id)->first();
        }
        if ($message == null) {
            throw new ChatException("Message not found.", 404);
        }
        if ($message->chatter_id == null || $message->chatter_id != $this->getChatter()->id) {
            throw new ChatException('Unauthorized', 403);
        }
        return $message;
    }

    public function inferChatOrCase()
    {
        $chatId = $this->input('chatId');
        if ($chatId > 0) {
            return 'chat';
        }
        return 'case';
    }

    public function getChatOrCaseId()
    {
        return $this->input($this->inferChatOrCase() . "Id");
    }
}
