<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required_without_all:userName,email,login', 'nullable', 'string', 'max:255'],
            'login' => ['required_without_all:identifier,userName,email', 'nullable', 'string', 'max:255'],
            'userName' => ['required_without_all:identifier,email,login', 'nullable', 'string', 'max:50'],
            'email' => ['required_without_all:identifier,userName,login', 'nullable', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function resolvedIdentifier(): string
    {
        return trim((string) ($this->input('identifier') ?? $this->input('login') ?? $this->input('userName') ?? $this->input('email')));
    }
}
