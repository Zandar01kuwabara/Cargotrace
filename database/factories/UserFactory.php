<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'company' => fake()->company(),
            'is_active' => true,
            'remember_token' => str()->random(10),
        ] ;
    }

    private function withRole(Role $role): static
    {
        return $this->state(fn () => []) ->afterMaking(fn (User $u) => $u->role = $role)
            ->afterCreating(fn (User $u) => $u->forceFill(['role' => $role])->save());
    }

    public function admin(): static
    {
        return $this->withRole(Role::Admin);
    }

    public function operator(): static
    {
        return $this->withRole(Role::Operator);
    }

    public function customer(): static
    {
        return $this->withRole(Role::Customer);
    }

    public function inactive(): static
    {
        return $this->afterCreating(fn (User $u) => $u->forceFill(['is_active' => false])->save());
    }
}
