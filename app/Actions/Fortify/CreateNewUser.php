<?php

namespace App\Actions\Fortify;

use App\Actions\Teams\CreateTeam;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Discount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private CreateTeam $createTeam)
    {
        //
    }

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

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $this->createTeam->handle($user, $user->name."'s Team", isPersonal: true);

            Discount::create([
                'code' => 'WELCOME'.Str::upper(Str::random(8)),
                'type' => 'percentage',
                'value' => 10,
                'is_active' => true,
                'campaign_name' => 'New customer welcome offer',
                'description' => '10% off one order of Rs 1,000 or more. Valid for 24 hours.',
                'minimum_subtotal' => 1000,
                'audience' => 'signup',
                'starts_at' => now(),
                'expires_at' => now()->addHours(24),
                'user_id' => $user->id,
            ]);

            return $user;
        });
    }
}
