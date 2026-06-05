<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name'     => 'Admin User',
            'email'    => 'admin@bribooks.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        // Reviewer
        User::create([
            'name'     => 'Reviewer User',
            'email'    => 'reviewer@bribooks.com',
            'password' => bcrypt('password'),
            'role'     => 'reviewer',
        ]);

        // Authors with books
        $authors = User::factory(3)->create(['role' => 'author']);

        foreach ($authors as $author) {
            // Each author gets 2 books
            Book::factory(2)->create(['user_id' => $author->id])->each(function (Book $book) {
                // Each book gets 3 chapters
                Chapter::factory(3)->create(['book_id' => $book->id])->each(function (Chapter $chapter, int $i) {
                    // Each chapter gets 2 pages
                    Page::factory(2)->sequence(
                        ['page_number' => 1],
                        ['page_number' => 2],
                    )->create(['chapter_id' => $chapter->id]);
                });
            });
        }

        // One published book
        $publishedAuthor = User::factory()->create(['role' => 'author', 'email' => 'author@bribooks.com', 'password' => bcrypt('password')]);
        $publishedBook   = Book::factory()->create([
            'user_id'      => $publishedAuthor->id,
            'title'        => 'The Published Story',
            'status'       => 'published',
            'published_at' => now(),
        ]);
        $chapter = Chapter::factory()->create(['book_id' => $publishedBook->id, 'title' => 'Chapter One']);
        Page::factory()->create(['chapter_id' => $chapter->id, 'page_number' => 1]);
    }
}
