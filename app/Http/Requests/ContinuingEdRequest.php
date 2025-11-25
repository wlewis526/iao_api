<?php

namespace App\Http\Requests;

class ContinuingEdRequest extends ApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function additionalRules(): array
    {
        return [
            //course date
            'DT' => 'required|date_format:Y-m-d|before:tomorrow',
            //course title
            'TT' => 'required|string|min:1',
            //course hours
            'HRS' => 'required|numeric|decimal:0,2|min:0.25|multiple_of:0.25',
            //instructor
            'INS' => 'required|string|min:1',
            //course category code
            'CAT' => 'required|exists:course_subjects,code',
            //sponsor
            'SPO' => 'required|string|min:1',
            //checkbox to certify that user has taken the course
            'CERT' => 'required|accepted',
        ];
    }

    public function additionalMessages(): array
    {
        return [
            'DT.required' => 'Date is required.',
            'DT.date_format' => 'Date must be in YYYY-MM-DD format.',
            'DT.before' => 'Date must be not be in the future.',
            'TT.required' => 'Course title is required.',
            'TT.string' => 'Course title is required.',
            'TT.min' => 'Course title is required.',
            'HRS.required' => 'Course hours is required.',
            'HRS.numeric' => 'Course hours must be a number.',
            'HRS.decimal' => 'Course hours cannot be specified to more than 2 decimal places.',
            'HRS.min' => 'Course hours must be at least 0.25.',
            'HRS.multiple_of' => 'Course hours must be in quarter-hour increments. ' .
                '(1.25, 1.5, 1.75 are allowed, 1.3 is not.)',
            'INS.required' => 'Instructor is required.',
            'INS.string' => 'Instructor is required.',
            'INS.min' => 'Instructor is required.',
            'CAT.required' => 'Subject code is required.',
            'CAT.exists' => 'That subject code is not recognized.',
            'SPO.required' => 'Sponsoring agency is required.',
            'SPO.string' => 'Sponsoring agency is required.',
            'SPO.min' => 'Sponsoring agency is required.',
            'CERT.required' => 'You must certify that you have taken the submitted course.',
            'CERT.accepted' => 'You must certify that you have taken the submitted course.',
        ];
    }
}
