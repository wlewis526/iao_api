<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

class ChatAddChattersByEmailRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
            'chatId' => 'required_if:caseId,null|exists:chats,id',
            'caseId' => 'required_if:chatId,null|exists:chats,id',
            'users' => 'required|array|min:1',
            'users.*.email' => 'required|email',
        ];
    }
}
