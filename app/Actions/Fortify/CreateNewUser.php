<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], $this->profileMessages())->validate();

        return User::create([
            'name' => $input['name'],
            'username' => strtolower($input['username']),
            'email' => strtolower($input['email']),
            'phone_wa' => $input['phone_wa'],
            'gender' => $input['gender'],
            'birth_date' => $input['birth_date'],
            'password' => $input['password'],
        ]);
    }
}
