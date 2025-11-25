<?php
namespace App\Http\Requests\Chat;

class ChatAddChattersByEmailRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
            'chatId' => 'required_without:caseId',
            'caseId' => 'required_without:chatId',
            'users' => 'required|array|min:1',
            'users.*.email' => 'required|email',
        ];
    }
}
