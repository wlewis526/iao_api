<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/*
 * For cases the value of 'type' will change from 'public' to 'case', but I don't see anywhere on the FE it would matter
 */
class ChatResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->chat_type,
            'created_by' => $this->owner_chatter_id,
            'created_at' => $this->created_at,
            'is_deleted' => intval($this->deleted_at != null),
            'created_by_name' => $this->whenLoaded('owner', function () {
                return $this->owner->name;
            }),
            'last_message_time' => $this->whenLoaded('lastMessage', function () {
                return $this->lastMessage->created_at;
            }),
            'total_message_count' => $this->when(
                ($this->messages_count ?? null) !== null, $this->messages_count),
            'member_ids' => $this->whenLoaded('chatters', function () {
                return implode(",", $this->chatters->sortBy('id')->map(function($chatter) {
                    return $chatter->iao_member_id ?? "0";
                })->toArray());
            }),
            'member_emails' => $this->whenLoaded('chatters', function () {
            return implode(",", $this->chatters->sortBy('id')->map(function($chatter) {
                    return $chatter->email ?? "";
                })->toArray());
            }),
            'member_intentionals' => $this->whenLoaded('chatters', function () {
                return implode(",", $this->chatters->sortBy('id')->map(function($chatter) {
                    return $chatter->inttentional ? 1 : 0;
                })->toArray());
            }),
            'section_names' => $this->whenLoaded('sections', function () {
                return implode(",", $this->sections->sortBy('name')->pluck('name')->toArray());
            }),
        ];
    }
}
