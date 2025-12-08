<?php
namespace App\Http\Requests\Chat;

class ChatterUpsertRequest extends ChatRequest
{
    //@override ChatRequest. Can't require a chatter already exist to create a chatter.
    public function authorize(): bool
    {
        return true;
    }

    public function additionalRules(): array
    {
        return [
            'firebase_token' => 'required|string|min:1',
            'name' => 'required|string|min:1',
            'email' => 'required|email',
        ];
    }
}
