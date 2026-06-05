<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class ChapterService
{
    public function create(User $user, Book $book, array $data): Chapter
    {
        $this->authorizeOwner($user, $book);
        $this->denyIfPublished($book);

        $maxOrder = $book->chapters()->max('order_index') ?? 0;

        return $book->chapters()->create([
            'title'       => $data['title'],
            'order_index' => $data['order_index'] ?? $maxOrder + 1,
        ]);
    }

    public function update(User $user, Chapter $chapter, array $data): Chapter
    {
        $this->authorizeOwner($user, $chapter->book);
        $this->denyIfPublished($chapter->book);

        $chapter->update(array_filter([
            'title'       => $data['title'] ?? null,
            'order_index' => $data['order_index'] ?? null,
        ], fn($v) => $v !== null));

        return $chapter->fresh();
    }

    public function delete(User $user, Chapter $chapter): void
    {
        $this->authorizeOwner($user, $chapter->book);
        $this->denyIfPublished($chapter->book);

        $chapter->delete();
    }

    private function authorizeOwner(User $user, Book $book): void
    {
        if ($book->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this book.');
        }
    }

    private function denyIfPublished(Book $book): void
    {
        if ($book->isPublished()) {
            throw new AuthorizationException('Published books are read-only.');
        }
    }
}
