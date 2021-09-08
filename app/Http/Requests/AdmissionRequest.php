<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdmissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'course' => 'required',
            'fullName' => 'required',
            'email' => 'required|unique:admissions',
            'phone' => 'required',
            'degree' => 'required',
            'experience' => 'required',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'course.required' => 'Course is required',
            'fullName.required' => 'Name is required',
            'email.required' => 'Email Address is required',
            'phone' => 'Phone no. is required',
            'degree' => 'Degree  is required',
            'experience' => 'Experience  is required',
            'email.unique' => 'You have already applied for this course.',
        ];
    }
}
