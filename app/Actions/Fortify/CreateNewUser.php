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
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $email = strtolower(trim($input['email']));

        // Akun Kemahasiswaan pertama bisa ditentukan lewat env, tanpa SSH.
        $role = ($email !== '' && $email === strtolower(trim((string) env('KEMAHASISWAAN_EMAIL'))))
            ? User::ROLE_KEMAHASISWAAN
            : User::ROLE_MAHASISWA;

        return User::create([
            'name' => trim($input['name']),
            'email' => $email,
            'nim' => trim($input['nim']),
            'password' => $input['password'],
            'role' => $role,
            'akun_aktif' => true,
        ]);
    }
}
