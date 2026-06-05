<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiService
{
    private string $apiKey;
    private string $baseUrl;
    private string $model;

    public function __construct()
    {
        $this->apiKey  = config('services.openai.key');
        $this->baseUrl = config('services.openai.url');
        $this->model   = config('services.openai.model');
    }

    public function analyze(Book $book): array
    {
        $content = $this->extractContent($book);

        $prompt = <<<PROMPT
You are a literary analyst. Analyze the following book content and return a JSON response with exactly these fields:
- "summary": A 2-3 paragraph summary of the book (string)
- "tags": An array of 3-6 genre/topic tags (array of strings)
- "reading_level": The reading level e.g. "Grade 5", "Young Adult", "College Level" (string)
- "writing_suggestions": An array of 2-4 specific writing improvement suggestions (array of strings)

Respond ONLY with valid JSON, no extra text.

Book Title: {$book->title}
Genre: {$book->genre}
Description: {$book->description}

Content:
{$content}
PROMPT;

        $response = Http::withToken($this->apiKey)
            ->timeout(60)
            ->post("{$this->baseUrl}/chat/completions", [
                'model'       => $this->model,
                'messages'    => [
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.7,
                'max_tokens'  => 1000,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenAI API request failed: ' . $response->body());
        }

        $text = $response->json('choices.0.message.content');

        $result = json_decode($text, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('OpenAI returned invalid JSON: ' . $text);
        }

        return [
            'summary'             => $result['summary'] ?? null,
            'tags'                => $result['tags'] ?? [],
            'reading_level'       => $result['reading_level'] ?? null,
            'writing_suggestions' => $result['writing_suggestions'] ?? [],
        ];
    }

    private function extractContent(Book $book): string
    {
        $parts = [];

        foreach ($book->chapters()->with('pages')->get() as $chapter) {
            $parts[] = "Chapter: {$chapter->title}";
            foreach ($chapter->pages as $page) {
                $parts[] = strip_tags($page->content);
            }
        }

        $fullContent = implode("\n", $parts);

       
        $words = explode(' ', $fullContent);
        if (count($words) > 3000) {
            $fullContent = implode(' ', array_slice($words, 0, 3000)) . '...';
        }

        return $fullContent;
    }
}
