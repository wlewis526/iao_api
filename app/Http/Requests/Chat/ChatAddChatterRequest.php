<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

class ChatAddChatterRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
                //don't validate that the chat exists here, we have to do that later anyway
            'chatId' => 'required_without:caseId',
            'caseId' => 'required_without:chatId',
            'userId' => 'required|exists:chatters,id',
        ];
    }
}
