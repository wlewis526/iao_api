<?php
namespace App\Http\Requests\Chat;

class ChatterGetByEmailRequest extends ChatRequest
{
    public function additionalRules(): array
    {
        return [
            'email' => 'required',
        ];
    }
}
