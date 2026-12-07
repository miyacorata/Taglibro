<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
final class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'sub' => (string) Str::uuid(),
            'preferred_username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'icon_url' => null,
            'biography' => 'テスト用の自己紹介です',
        ];
    }
}
