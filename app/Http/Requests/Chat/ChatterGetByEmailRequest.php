<?php
namespace App\Http\Requests\Chat;

class ChatterGetByEmailRequest extends ChatRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required',
        ];
    }
}
