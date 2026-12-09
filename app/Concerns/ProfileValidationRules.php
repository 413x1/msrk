<?php

namespace App\Concerns;

use App\Enums\Gender;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            ...$this->personalRules($userId),
        ];
    }

    /**
     * FR-AUTH-02: username, nomor WhatsApp, jenis kelamin, tanggal lahir.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function personalRules(?int $userId = null): array
    {
        return [
            'username' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9_.]+$/',
                $userId === null ? Rule::unique(User::class) : Rule::unique(User::class)->ignore($userId),
            ],
            'phone_wa' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
        ];
    }

    /**
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function profileMessages(): array
    {
        return [
            'email.unique' => 'Email sudah digunakan, silakan login.', // FR-AUTH-04 / BR-05
            'username.regex' => 'Username hanya boleh huruf, angka, titik, dan garis bawah.',
            'phone_wa.regex' => 'Nomor WhatsApp tidak valid (contoh: 081234567890).',
        ];
    }
}
