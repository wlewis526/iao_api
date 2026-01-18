<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

class ChatCreateRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
            'title' => 'required|string|min:1|max:255',
            'type' => 'required|in:' . implode(',', array_filter(Chat::CHAT_TYPES, function($value) {
                    return $value !== 'public';
                })),
            'description' => 'required_if:type,case,referral|string|min:1|max:255',
            'is_anonymous' => 'boolean',
        ];
    }
}
