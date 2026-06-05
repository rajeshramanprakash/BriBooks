<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'min:2', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],

        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'The name field is required.',
            'name.min'           => 'Name must be at least 2 characters.',
            'name.max'           => 'Name cannot exceed 255 characters.',
            'email.required'     => 'The email field is required.',
            'email.email'        => 'Please provide a valid email address.',
            'email.unique'       => 'This email is already registered.',
            'password.required'  => 'The password field is required.',
            'password.min'       => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',

        ];
    }
}
