<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'role_id' => Role::where('name', 'student')->value('id'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'Password12345', // hashed by the model cast
            'institution_name' => fake()->company(),
            'institution_type' => 'university',
            'account_status' => 'approved',
            'consent_accepted_at' => now(),
        ];
    }

    public function role(string $name): static
    {
        return $this->state(fn () => ['role_id' => Role::where('name', $name)->value('id')]);
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['account_status' => $status]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}