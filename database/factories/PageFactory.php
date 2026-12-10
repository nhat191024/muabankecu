<?php

namespace Database\Factories;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => PageType::Static,
            'title' => $title = rtrim(fake()->unique()->sentence(3), '.'),
            'slug' => Str::slug($title),
            'content' => fake()->paragraphs(3, true),
            'status' => PublishStatus::Draft,
        ];
    }

    /**
     * Indicate that the record is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PublishStatus::Published,
        ]);
    }

    /**
     * Indicate that the page targets an area.
     */
    public function area(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => PageType::Area,
            'area_name' => fake()->city(),
        ]);
    }
}
