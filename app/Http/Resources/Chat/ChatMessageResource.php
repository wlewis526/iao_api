<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMessageResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chat_id' => $this->chat_id,
            'sender_id' => $this->chatter_id,
            'message' => $this->message,
            'created_at' => $this->created_at,
            'is_deleted' => intval($this->deleted_at != null),
            'name' => $this->whenLoaded('chatter', $this->chatter->name),
            'email' => $this->whenLoaded('chatter', $this->chatter->email),
            'attachments' => $this->whenLoaded('attachments', AttachmentResource::collection($this->attachments)),
        ];
    }
}
