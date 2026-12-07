<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => Role::Gerente->value,
            'active' => true,
        ];
    }

    public function superadmin(): static
    {
        return $this->state(['role' => Role::Superadmin->value]);
    }

    public function gerente(): static
    {
        return $this->state(['role' => Role::Gerente->value]);
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
