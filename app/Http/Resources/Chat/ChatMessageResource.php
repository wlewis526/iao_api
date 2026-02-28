<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

class ChatMessageResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $isAnon = $this->chat?->is_anonymous && $this->chatter_id == $this->chat->owner_chatter_id;
        $chatterUserId = $this->chatter?->user_id;
        $isCurrentUser = $chatterUserId != null && $chatterUserId == Auth::user()->id;
        return [
            'id' => $this->id,
            'chat_id' => $this->chat_id,
            'sender_id' => ($isAnon && !$isCurrentUser) ? 0 : $this->chatter_id,
            'message' => $this->message,
            'sequence_order' => $this->sequence_order ?? 0,
            'quoted_id' => $this->quoted_id,
            'quoted_name' => $this->quoted_name,
            'quoted_text' => $this->quoted_text,
            'created_at' => $this->created_at,
            'is_deleted' => intval($this->deleted_at != null),
            'name' => $this->whenLoaded('chatter', $isAnon ? "Anonymous" : ($this->chatter?->name ?? "")),
            'email' => $this->whenLoaded('chatter', $isAnon ? "anonymous@no-email.com" : ($this->chatter->email ?? "")),
            'attachments' => $this->whenLoaded('attachments', AttachmentResource::collection($this->attachments)),
        ];
    }
}
