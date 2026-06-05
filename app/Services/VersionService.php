<?php

namespace App\Services;

use App\Events\BookVersionCreated;
use App\Models\Book;
use App\Models\BookVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class VersionService
{
    public function createSnapshot(User $user, Book $book, ?string $label = null): BookVersion
    {
        if ($book->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this book.');
        }

        $lastVersion = $book->versions()->max('version_number') ?? 0;

        $snapshot = [
            'metadata' => [
                'id'          => $book->id,
                'title'       => $book->title,
                'description' => $book->description,
                'genre'       => $book->genre,
                'status'      => $book->status,
                'created_at'  => $book->created_at,
                'updated_at'  => $book->updated_at,
            ],
            'chapters' => $book->chapters()->with('pages')->get()->map(function ($chapter) {
                return [
                    'id'          => $chapter->id,
                    'title'       => $chapter->title,
                    'order_index' => $chapter->order_index,
                    'pages'       => $chapter->pages->map(fn($page) => [
                        'id'          => $page->id,
                        'page_number' => $page->page_number,
                        'content'     => $page->content,
                    ])->toArray(),
                ];
            })->toArray(),
        ];

        $version = $book->versions()->create([
            'version_number' => $lastVersion + 1,
            'snapshot'       => $snapshot,
            'created_by'     => $user->id,
            'label'          => $label,
        ]);

        event(new BookVersionCreated($version));

        return $version;
    }

    public function rollback(User $user, Book $book, BookVersion $version): Book
    {
        if ($book->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this book.');
        }

        if ($book->isPublished()) {
            throw new AuthorizationException('Published books are read-only.');
        }

        $snapshot = $version->snapshot;

        $book->update([
            'title'       => $snapshot['metadata']['title'],
            'description' => $snapshot['metadata']['description'],
            'genre'       => $snapshot['metadata']['genre'],
        ]);

        $book->chapters()->delete();

        foreach ($snapshot['chapters'] as $chapterData) {
            $chapter = $book->chapters()->create([
                'title'       => $chapterData['title'],
                'order_index' => $chapterData['order_index'],
            ]);

            foreach ($chapterData['pages'] as $pageData) {
                $chapter->pages()->create([
                    'content'     => $pageData['content'],
                    'page_number' => $pageData['page_number'],
                ]);
            }
        }

        return $book->fresh();
    }
}
