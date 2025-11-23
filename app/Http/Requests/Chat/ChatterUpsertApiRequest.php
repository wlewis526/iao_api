<?php
namespace App\Http\Requests\Chat;

class ChatterUpsertApiRequest extends ChatApiRequest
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
