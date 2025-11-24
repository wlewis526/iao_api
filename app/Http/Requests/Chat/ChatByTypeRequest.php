<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

class ChatByTypeRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
            'type' => 'required|in:' . implode(',', Chat::CHAT_TYPES),
        ];
    }
}
