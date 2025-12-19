<?php

namespace App\Http\Requests;

/*
 * TODO: Validation rules here are pretty permissive because the GravityForms form is pretty permissive too
 */
class SetProfileRequest extends ApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function additionalRules(): array
    {
        return [
            'SAL' => 'nullable|string|max:255',
            'FN' => 'required|string|max:255',
            'MN' => 'nullable|string|max:255',
            'LN' => 'required|string|max:255',
            'SUF' => 'nullable|string|max:255',
            'DEG' => 'nullable|string|max:255',
            'EM' => 'required|string|email:filter|max:255',
            'WB' => 'nullable|string|starts_with:http|max:255',
            'PH' => 'nullable|string|max:255',
            'FX' => 'nullable|string|max:255',
            'CTRY' => 'nullable|string|max:255',
            'ADD1' => 'nullable|string|max:255',
            'ADD2' => 'nullable|string|max:255',
            'CITY' => 'nullable|string|max:255',
            'ST' => 'nullable|string|max:255',
            'PST' => 'nullable|string|max:255',
            'TCA' => 'boolean',
            'TCOS' => 'boolean',
            'TEW' => 'boolean',
            'TFBA' => 'boolean',
            'TFUN' => 'boolean',
            'TSA' => 'boolean',
            'TSW' => 'boolean',
            'TTE' => 'boolean',
            'TTMD' => 'boolean',
        ];
    }

    public function additionalMessages(): array
    {
        //only doing the ones users are likely to see here
        return [
            'FN.required' => "First name is required.",
            'LN.required' => "Last name is required.",
            'EM.required' => "Email is required.",
            'EM.email' => "Please enter a valid email address.",
            'WB.starts_with' => "Website must begin with the protocol - http: or https:",
        ];
    }
}
