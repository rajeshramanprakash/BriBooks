<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_create_version_snapshot(): void
    {
        $user  = User::factory()->create(['role' => 'author']);
        $token = auth('api')->login($user);
        $book  = Book::factory()->create(['user_id' => $user->id]);
        $chapter = Chapter::factory()->create(['book_id' => $book->id]);
        $chapter->pages()->create(['content' => '<p>Hello world</p>', 'page_number' => 1]);

        $response = $this->withToken($token)->postJson("/api/books/{$book->id}/versions", [
            'label' => 'v1.0',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('version.version_number', 1)
            ->assertJsonPath('version.label', 'v1.0');

        $this->assertDatabaseHas('book_versions', ['book_id' => $book->id, 'version_number' => 1]);
    }

    public function test_version_snapshot_contains_book_metadata_chapters_and_pages(): void
    {
        $user    = User::factory()->create(['role' => 'author']);
        $token   = auth('api')->login($user);
        $book    = Book::factory()->create(['user_id' => $user->id, 'title' => 'Snapshot Book']);
        $chapter = Chapter::factory()->create(['book_id' => $book->id, 'title' => 'Chapter One']);
        $chapter->pages()->create(['content' => '<p>Page content</p>', 'page_number' => 1]);

        $response = $this->withToken($token)->postJson("/api/books/{$book->id}/versions");
        $version  = $response->json('version');

        $this->assertEquals('Snapshot Book', $version['snapshot']['metadata']['title']);
        $this->assertCount(1, $version['snapshot']['chapters']);
        $this->assertEquals('Chapter One', $version['snapshot']['chapters'][0]['title']);
        $this->assertCount(1, $version['snapshot']['chapters'][0]['pages']);
    }

    public function test_version_numbers_increment(): void
    {
        $user  = User::factory()->create(['role' => 'author']);
        $token = auth('api')->login($user);
        $book  = Book::factory()->create(['user_id' => $user->id]);

        $this->withToken($token)->postJson("/api/books/{$book->id}/versions");
        $response = $this->withToken($token)->postJson("/api/books/{$book->id}/versions");

        $response->assertStatus(201)->assertJsonPath('version.version_number', 2);
    }

    public function test_author_cannot_create_version_for_another_authors_book(): void
    {
        $user  = User::factory()->create(['role' => 'author']);
        $token = auth('api')->login($user);
        $other = User::factory()->create(['role' => 'author']);
        $book  = Book::factory()->create(['user_id' => $other->id]);

        $this->withToken($token)->postJson("/api/books/{$book->id}/versions")
            ->assertStatus(403);
    }

    public function test_author_can_list_versions(): void
    {
        $user  = User::factory()->create(['role' => 'author']);
        $token = auth('api')->login($user);
        $book  = Book::factory()->create(['user_id' => $user->id]);

        $this->withToken($token)->postJson("/api/books/{$book->id}/versions");
        $this->withToken($token)->postJson("/api/books/{$book->id}/versions");

        $response = $this->withToken($token)->getJson("/api/books/{$book->id}/versions");
        $response->assertOk()->assertJsonCount(2);
    }
}
