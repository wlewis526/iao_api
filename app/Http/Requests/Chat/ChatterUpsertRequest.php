<?php
namespace App\Http\Requests\Chat;

class ChatterUpsertRequest extends ChatRequest
{
    public function rules(): array
    {
        return [
            'firebase_token' => 'required',
            'name' => 'required',
            'email' => 'required|email',
        ];
    }
}
