<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TeamMatesRequest extends FormRequest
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
            'full_name' => 'required',
            'father_name' => 'required',
            'email' => 'required|email',
            'phone_mobile' => 'required',
            'phone_home' => 'required',
            'address1' => 'required',
            'address2' => 'required',
            'city' => 'required',
            'date_of_birth' => 'required'
        ];
    }

}
