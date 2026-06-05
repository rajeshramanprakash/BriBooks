<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private function authorToken(): array
    {
        $user  = User::factory()->create(['role' => 'author']);
        $token = auth('api')->login($user);
        return [$user, $token];
    }

    public function test_author_can_create_book(): void
    {
        [$user, $token] = $this->authorToken();

        $response = $this->withToken($token)->postJson('/api/books', [
            'title'       => 'My First Book',
            'description' => 'A great story.',
            'genre'       => 'Fiction',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('book.title', 'My First Book')
            ->assertJsonPath('book.status', 'draft');

        $this->assertDatabaseHas('books', ['user_id' => $user->id, 'title' => 'My First Book']);
    }

    public function test_reviewer_cannot_create_book(): void
    {
        $reviewer = User::factory()->create(['role' => 'reviewer']);
        $token    = auth('api')->login($reviewer);

        $this->withToken($token)->postJson('/api/books', ['title' => 'Book'])
            ->assertStatus(403);
    }

    public function test_author_can_list_own_books(): void
    {
        [$user, $token] = $this->authorToken();
        Book::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->withToken($token)->getJson('/api/books');
        $response->assertOk()->assertJsonPath('total', 3);
    }

    public function test_author_can_update_own_book(): void
    {
        [$user, $token] = $this->authorToken();
        $book           = Book::factory()->create(['user_id' => $user->id]);

        $response = $this->withToken($token)->putJson("/api/books/{$book->id}", [
            'title' => 'Updated Title',
        ]);

        $response->assertOk()->assertJsonPath('book.title', 'Updated Title');
    }

    public function test_author_cannot_update_another_authors_book(): void
    {
        [, $token] = $this->authorToken();
        $other     = User::factory()->create(['role' => 'author']);
        $book      = Book::factory()->create(['user_id' => $other->id]);

        $this->withToken($token)->putJson("/api/books/{$book->id}", ['title' => 'Hack'])
            ->assertStatus(403);
    }

    public function test_author_cannot_update_published_book(): void
    {
        [$user, $token] = $this->authorToken();
        $book           = Book::factory()->create(['user_id' => $user->id, 'status' => 'published']);

        $this->withToken($token)->putJson("/api/books/{$book->id}", ['title' => 'New'])
            ->assertStatus(403);
    }

    public function test_author_can_delete_own_draft_book(): void
    {
        [$user, $token] = $this->authorToken();
        $book           = Book::factory()->create(['user_id' => $user->id]);

        $this->withToken($token)->deleteJson("/api/books/{$book->id}")->assertOk();
        $this->assertSoftDeleted('books', ['id' => $book->id]);
    }
}
