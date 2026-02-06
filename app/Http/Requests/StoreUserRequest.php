<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'required|string|min:9|unique:users,phone',
            'emails' => 'required|array|min:1',
            'emails.*' => 'required|email|unique:emails,address',
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'phone.required' => 'Phone number is required.',
            'phone.min' => 'Phone number must be at least 9 characters.',
            'phone.unique' => 'This phone number is already registered.',
            'emails.required' => 'At least one email address is required.',
            'emails.min' => 'At least one email address is required.',
            'emails.*.email' => 'Please provide a valid email address.',
            'emails.*.unique' => 'The email :input is already in use.',
        ];
    }
}
