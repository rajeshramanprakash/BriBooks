<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpWord\IOFactory;

class DocumentConversionService
{
    public function convert(User $user, Book $book, UploadedFile $file): array
    {
        if ($book->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this book.');
        }

        if ($book->isPublished()) {
            throw new AuthorizationException('Published books are read-only.');
        }

        $storedPath = $file->store('manuscripts', 'local');
        $fullPath   = storage_path('app/' . $storedPath);

        $phpWord = IOFactory::load($fullPath);

        $pages   = [];
        $chapter = Chapter::firstOrCreate(
            ['book_id' => $book->id, 'title' => 'Imported Chapter'],
            ['order_index' => ($book->chapters()->max('order_index') ?? 0) + 1]
        );

        $pageNumber  = ($chapter->pages()->max('page_number') ?? 0) + 1;
        $currentHtml = '';
        $wordCount   = 0;
        $wordsPerPage = 300;

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $text = $this->extractText($element);
                if ($text === '') {
                    continue;
                }

                $currentHtml .= '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>';
                $wordCount   += str_word_count($text);

                if ($wordCount >= $wordsPerPage) {
                    $page = $chapter->pages()->create([
                        'content'     => $currentHtml,
                        'page_number' => $pageNumber++,
                    ]);
                    $pages[]      = $page;
                    $currentHtml  = '';
                    $wordCount    = 0;
                }
            }
        }

        if ($currentHtml !== '') {
            $page    = $chapter->pages()->create([
                'content'     => $currentHtml,
                'page_number' => $pageNumber,
            ]);
            $pages[] = $page;
        }

        return $pages;
    }

    private function extractText(mixed $element): string
    {
        if (method_exists($element, 'getText')) {
            return (string) $element->getText();
        }

        if (method_exists($element, 'getElements')) {
            $parts = [];
            foreach ($element->getElements() as $child) {
                $parts[] = $this->extractText($child);
            }
            return implode(' ', array_filter($parts));
        }

        return '';
    }
}
