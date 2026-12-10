<?php

namespace Database\Factories;

use App\Models\Banner;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'media_id' => Media::factory(),
            'title' => fake()->sentence(),
            'link_url' => fake()->url(),
        ];
    }
}
