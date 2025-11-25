<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

class ChatCreateRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
            'title' => 'required|string|min:1|max:255',
            'type' => 'required|in:' . implode(',', Chat::CHAT_TYPES),
        ];
    }
}
