<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare input data before validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('access_code') && is_string($this->input('password'))) {
            $this->merge([
                'access_code' => $this->input('password'),
            ]);
        }

        if ($this->has('username') && is_string($this->username)) {
            $this->merge([
                'username' => trim($this->username),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'access_code' => ['required', 'string'],
            'remember' => ['boolean'],
        ];
    }

    public function shouldRemember(): bool
    {
        return $this->boolean('remember');
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Please enter your username.',
            'access_code.required' => 'Please enter your access code.',
        ];
    }
}
