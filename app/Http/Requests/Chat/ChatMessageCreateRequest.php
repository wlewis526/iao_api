<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

class ChatMessageCreateRequest extends ChatRequest
{
    //old server has a sender_id. We don't care. It's always the current user.
    public function additionalRules() : array
    {
        return [
            'message' => 'required|string|notEmpty|max:255',
        ];
    }
}
