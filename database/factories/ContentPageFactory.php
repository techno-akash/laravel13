<?php

namespace Database\Factories;

use App\Models\ContentPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ContentPage> */
class ContentPageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return ['title' => Str::title($title), 'slug' => Str::slug($title), 'body' => fake()->paragraphs(2, true)];
    }
}
