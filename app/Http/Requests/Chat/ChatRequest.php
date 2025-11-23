<?php
namespace App\Http\Requests\Chat;

use Illuminate\Support\Facades\Auth;

class ChatRequest extends ChatApiRequest
{
    public function authorize(): bool
    {
        return $this->getChatter() != null;
    }

    public function getChatter()
    {
        return Auth::user()?->chatter;
    }
}
