<?php

namespace Database\Factories;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location' => MenuLocation::Main,
            'label' => fake()->words(2, true),
            'url' => '/'.fake()->slug(),
        ];
    }

    /**
     * Indicate that the item belongs to the footer.
     */
    public function footer(): static
    {
        return $this->state(fn (array $attributes) => [
            'location' => MenuLocation::Footer,
        ]);
    }
}
