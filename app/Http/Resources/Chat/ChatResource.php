<?php

namespace App\Http\Resources\Chat;

use App\Models\Chatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/*
 * For cases the value of 'type' will change from 'public' to 'case', but I don't see anywhere on the FE it would matter
 */
class ChatResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $isAnonAndNotOwner = false;
        $isAnonAndOwner = false;
        if ($this->is_anonymous) {
            $owner = $this->owner;
            if ($owner == null) {
                $isAnonAndNotOwner = true;
            } else if ($owner->user_id == Auth::user()->id) {
                $isAnonAndOwner = true;
            } else {
                $isAnonAndNotOwner = true;
            }
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->chat_type,
            'created_by' => $isAnonAndNotOwner ? null : $this->owner_chatter_id,
            'created_at' => $this->created_at,
            'is_anonymous' => $this->is_anonymous,
            'is_deleted' => intval($this->deleted_at != null),
            'created_by_name' => $this->whenLoaded('owner', function () use ($isAnonAndOwner) {
                if ($isAnonAndOwner) {
                    return "You (Anonymous)";
                }
                if ($this->is_anonymous) {
                    return "Anonymous";
                }
                return $this->owner->name;
            }),
            'last_message_time' => $this->whenLoaded('lastMessage', function () {
                return $this->lastMessage->created_at;
            }),
            'total_message_count' => $this->when(
                ($this->messages_count ?? null) !== null, $this->messages_count),
            'member_ids' => $this->whenLoaded('chatters', function () {
                return implode(",", $this->chatters->sortBy('id')->map(function($chatter) {
                    if ($this->is_anonymous && $chatter->id == $this->owner_chatter_id) {
                        return "0";
                    }
                    return $chatter->iao_member_id ?? "0";
                })->toArray());
            }),
            'member_emails' => $this->whenLoaded('chatters', function () {
            return implode(",", $this->chatters->sortBy('id')->map(function($chatter) {
                    if ($this->is_anonymous && $chatter->id == $this->owner_chatter_id) {
                        return "anonymous@no-email.com";
                    }
                    return $chatter->email ?? "";
                })->toArray());
            }),
            'member_intentionals' => $this->whenLoaded('chatters', function () {
                return implode(",", $this->chatters->sortBy('id')->map(function($chatter) {
                    return $chatter->pivot?->intentional ? 1 : 0;
                })->toArray());
            }),
            'section_names' => $this->whenLoaded('sections', function () {
                return implode(",", $this->sections->sortBy('name')->pluck('name')->toArray());
            }),
        ];
    }
}
