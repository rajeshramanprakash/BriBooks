<?php

namespace Database\Factories;

use App\Models\Chapter;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

class PageFactory extends Factory
{
    protected $model = Page::class;

    public function definition(): array
    {
        return [
            'chapter_id'  => Chapter::factory(),
            'content'     => '<p>' . implode('</p><p>', fake()->paragraphs(3)) . '</p>',
            'page_number' => fake()->numberBetween(1, 50),
        ];
    }
}
