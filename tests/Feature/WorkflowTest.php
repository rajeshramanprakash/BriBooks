<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeBook(string $status = 'draft'): array
    {
        $author   = User::factory()->create(['role' => 'author']);
        $token    = auth('api')->login($author);
        $book     = Book::factory()->create(['user_id' => $author->id, 'status' => $status]);
        $chapter  = Chapter::factory()->create(['book_id' => $book->id]);
        $chapter->pages()->create(['content' => 'Clean content without bad words', 'page_number' => 1]);
        return [$author, $token, $book];
    }

    public function test_author_can_submit_clean_draft_book(): void
    {
        [, $token, $book] = $this->makeBook('draft');

        $response = $this->withToken($token)->postJson("/api/books/{$book->id}/submit");

        $response->assertOk()->assertJsonPath('book.status', 'submitted');
    }

    public function test_non_author_cannot_submit(): void
    {
        [, , $book]   = $this->makeBook('draft');
        $reviewer     = User::factory()->create(['role' => 'reviewer']);
        $reviewerToken = auth('api')->login($reviewer);

        $this->withToken($reviewerToken)->postJson("/api/books/{$book->id}/submit")
            ->assertStatus(403);
    }

    public function test_book_fails_moderation_with_profanity(): void
    {
        $author  = User::factory()->create(['role' => 'author']);
        $token   = auth('api')->login($author);
        $book    = Book::factory()->create(['user_id' => $author->id, 'status' => 'draft']);
        $chapter = Chapter::factory()->create(['book_id' => $book->id]);
        $chapter->pages()->create(['content' => 'This damn story is great', 'page_number' => 1]);

        $this->withToken($token)->postJson("/api/books/{$book->id}/submit")
            ->assertStatus(422)
            ->assertJsonPath('errors.moderation.0', fn($v) => str_contains($v, 'damn'));
    }

    public function test_reviewer_can_approve_submitted_book(): void
    {
        [, , $book] = $this->makeBook('submitted');
        $reviewer   = User::factory()->create(['role' => 'reviewer']);
        $token      = auth('api')->login($reviewer);

        $response = $this->withToken($token)->postJson("/api/books/{$book->id}/approve");

        $response->assertOk()->assertJsonPath('book.status', 'approved');
    }

    public function test_author_cannot_approve_book(): void
    {
        [$author, $token, $book] = $this->makeBook('submitted');

        $this->withToken($token)->postJson("/api/books/{$book->id}/approve")
            ->assertStatus(403);
    }

    public function test_reviewer_can_reject_submitted_book(): void
    {
        [, , $book] = $this->makeBook('submitted');
        $reviewer   = User::factory()->create(['role' => 'reviewer']);
        $token      = auth('api')->login($reviewer);

        $response = $this->withToken($token)->postJson("/api/books/{$book->id}/reject");

        $response->assertOk()->assertJsonPath('book.status', 'draft');
    }

    public function test_admin_can_publish_approved_book(): void
    {
        [, , $book] = $this->makeBook('approved');
        $admin      = User::factory()->create(['role' => 'admin']);
        $token      = auth('api')->login($admin);

        $response = $this->withToken($token)->postJson("/api/books/{$book->id}/publish");

        $response->assertOk()->assertJsonPath('book.status', 'published');
    }

    public function test_reviewer_cannot_publish_book(): void
    {
        [, , $book] = $this->makeBook('approved');
        $reviewer   = User::factory()->create(['role' => 'reviewer']);
        $token      = auth('api')->login($reviewer);

        $this->withToken($token)->postJson("/api/books/{$book->id}/publish")
            ->assertStatus(403);
    }

    public function test_cannot_submit_already_submitted_book(): void
    {
        [, $token, $book] = $this->makeBook('submitted');

        $this->withToken($token)->postJson("/api/books/{$book->id}/submit")
            ->assertStatus(422);
    }

    public function test_published_book_is_read_only(): void
    {
        [$author, $token, $book] = $this->makeBook('published');

        $this->withToken($token)->putJson("/api/books/{$book->id}", ['title' => 'New'])
            ->assertStatus(403);
    }
}
