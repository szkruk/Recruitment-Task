<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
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
        $user = $this->route('user');

        return [
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'phone' => [
                'sometimes',
                'string',
                'min:9',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'emails' => 'sometimes|array|min:1',
            'emails.*' => [
                'required',
                'email',
                Rule::unique('emails', 'address')->where(function ($query) use ($user) {
                    return $query->where('user_id', '!=', $user->id);
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.min' => 'Phone number must be at least 9 characters.',
            'phone.unique' => 'This phone number is already registered.',
            'emails.min' => 'At least one email address is required.',
            'emails.*.email' => 'Please provide a valid email address.',
            'emails.*.unique' => 'The email :input is already in use.',
        ];
    }
}
