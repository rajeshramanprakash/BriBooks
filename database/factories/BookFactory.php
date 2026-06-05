<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'title'       => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'genre'       => fake()->randomElement(['Fiction', 'Non-Fiction', 'Fantasy', 'Mystery']),
            'status'      => 'draft',
        ];
    }
}
