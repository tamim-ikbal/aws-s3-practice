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
            'email' => [...$this->emailRules(), ...$this->registrationDomainRules()],
            'password' => $this->passwordRules(),
        ], [
            'email.ends_with' => __('Only @:domain email addresses can register.', ['domain' => config('app.registration_email_domain')]),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }

    /**
     * Restrict registration to the company email domain in production.
     *
     * @return array<int, string>
     */
    private function registrationDomainRules(): array
    {
        if (! app()->isProduction()) {
            return [];
        }

        return ['ends_with:@'.config('app.registration_email_domain')];
    }
}
