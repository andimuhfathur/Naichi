<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->name === 'admin';
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($user?->getKey()),
            ],

            'password' => [
                'nullable',
                'string',
                'min:12',
            ],

            'role' => [
                'required',
                'string',
                Rule::in([
                    'cashier',
                    'kitchen',
                    'stocker',
                ]),
            ],
        ];
    }
}
