<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\ModerationResult;
use App\Services\ModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ModerationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ModerationService();
    }

    public function test_clean_content_passes_moderation(): void
    {
        $book    = Book::factory()->create(['title' => 'Clean Book', 'description' => 'A wonderful story']);
        $chapter = Chapter::factory()->create(['book_id' => $book->id, 'title' => 'Chapter One']);
        $chapter->pages()->create(['content' => 'Once upon a time in a great land.', 'page_number' => 1]);

        $result = $this->service->moderate($book);

        $this->assertInstanceOf(ModerationResult::class, $result);
        $this->assertTrue($result->passed);
        $this->assertEmpty($result->flags);
    }

    public function test_profanity_fails_moderation(): void
    {
        $book    = Book::factory()->create(['title' => 'Bad Book']);
        $chapter = Chapter::factory()->create(['book_id' => $book->id]);
        $chapter->pages()->create(['content' => 'This is a damn story', 'page_number' => 1]);

        $result = $this->service->moderate($book);

        $this->assertFalse($result->passed);
        $this->assertArrayHasKey('profanity', $result->flags);
        $this->assertContains('damn', $result->flags['profanity']);
    }

    public function test_restricted_words_fail_moderation(): void
    {
        $book    = Book::factory()->create(['title' => 'Restricted Book']);
        $chapter = Chapter::factory()->create(['book_id' => $book->id]);
        $chapter->pages()->create(['content' => 'They built a bomb in the story.', 'page_number' => 1]);

        $result = $this->service->moderate($book);

        $this->assertFalse($result->passed);
        $this->assertArrayHasKey('restricted_words', $result->flags);
        $this->assertContains('bomb', $result->flags['restricted_words']);
    }

    public function test_moderation_result_is_persisted(): void
    {
        $book = Book::factory()->create();
        Chapter::factory()->create(['book_id' => $book->id]);

        $this->service->moderate($book);

        $this->assertDatabaseHas('moderation_results', ['book_id' => $book->id]);
    }
}
