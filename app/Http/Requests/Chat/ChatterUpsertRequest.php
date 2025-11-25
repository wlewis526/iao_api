<?php
namespace App\Http\Requests\Chat;

class ChatterUpsertRequest extends ChatRequest
{
    public function additionalRules(): array
    {
        return [
            'firebase_token' => 'required|string|min:1',
            'name' => 'required|string|min:1',
            'email' => 'required|email',
        ];
    }
}
