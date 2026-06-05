<?php

namespace App\Services;

use App\Models\Book;
use App\Models\ModerationResult;

class ModerationService
{
    private const PROFANITY_LIST = [
        'damn', 'hell', 'crap', 'ass', 'bastard', 'bitch', 'shit', 'fuck',
    ];

    private const RESTRICTED_WORDS = [
        'bomb', 'terrorist', 'weapon', 'hack', 'exploit', 'malware',
    ];

    public function moderate(Book $book): ModerationResult
    {
        $content = $this->extractBookContent($book);
        $flags   = [];

        $profanityHits = $this->detectWords($content, self::PROFANITY_LIST);
        if (!empty($profanityHits)) {
            $flags['profanity'] = $profanityHits;
        }

        $restrictedHits = $this->detectWords($content, self::RESTRICTED_WORDS);
        if (!empty($restrictedHits)) {
            $flags['restricted_words'] = $restrictedHits;
        }

        $passed = empty($flags);

        return ModerationResult::create([
            'book_id'    => $book->id,
            'passed'     => $passed,
            'flags'      => $flags,
            'checked_at' => now(),
        ]);
    }

    private function extractBookContent(Book $book): string
    {
        $parts = [$book->title, $book->description];

        foreach ($book->chapters()->with('pages')->get() as $chapter) {
            $parts[] = $chapter->title;
            foreach ($chapter->pages as $page) {
                $parts[] = strip_tags($page->content);
            }
        }

        return strtolower(implode(' ', array_filter($parts)));
    }

    private function detectWords(string $content, array $wordList): array
    {
        $found = [];
        foreach ($wordList as $word) {
            
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $content)) {
                $found[] = $word;
            }
        }
        return $found;
    }
}
