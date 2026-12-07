<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Article>
 */
final class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => Str::lower(Str::random(12)),
            'title' => fake()->sentence(),
            'content' => "# 見出し\n\n本文です。",
            'description' => fake()->sentence(),
            'top_image_url' => null,
            'user_id' => User::factory(),
            'published' => true,
        ];
    }

    /**
     * 非公開（下書き）状態
     */
    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'published' => false,
        ]);
    }
}
