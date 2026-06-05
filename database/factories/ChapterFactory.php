<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Chapter;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChapterFactory extends Factory
{
    protected $model = Chapter::class;

    public function definition(): array
    {
        return [
            'book_id'     => Book::factory(),
            'title'       => 'Chapter ' . fake()->word(),
            'order_index' => fake()->numberBetween(1, 100),
        ];
    }
}
