<?php

namespace Database\Factories;

use App\Enums\CategoryType;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CategoryType::Product,
            'name' => $name = rtrim(fake()->unique()->sentence(3), '.'),
            'slug' => Str::slug($name),
        ];
    }

    /**
     * Indicate that the category groups posts.
     */
    public function post(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CategoryType::Post,
        ]);
    }
}
