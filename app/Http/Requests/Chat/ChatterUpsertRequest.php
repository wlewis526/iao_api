<?php
namespace App\Http\Requests\Chat;

class ChatterUpsertRequest extends ChatRequest
{
    public function additionalRules(): array
    {
        return [
            'firebase_token' => 'required',
            'name' => 'required',
            'email' => 'required|email',
        ];
    }
}
