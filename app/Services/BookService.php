<?php

namespace App\Services;

use App\Events\BookCreated;
use App\Models\Book;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Auth\Access\AuthorizationException;

class BookService
{
    public function listForUser(User $user): LengthAwarePaginator
    {
        return Book::where('user_id', $user->id)
            ->withCount(['chapters', 'versions'])
            ->latest()
            ->paginate(15);
    }

    public function create(User $user, array $data): Book
    {
        $book = $user->books()->create([
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'genre'       => $data['genre'] ?? null,
            'status'      => 'draft',
        ]);

        event(new BookCreated($book));

        return $book;
    }

    public function update(User $user, Book $book, array $data): Book
    {
        $this->authorizeOwner($user, $book);
        $this->denyIfPublished($book);

        $book->update(array_filter([
            'title'       => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'genre'       => $data['genre'] ?? null,
        ], fn($v) => $v !== null));

        return $book->fresh();
    }

    public function delete(User $user, Book $book): void
    {
        $this->authorizeOwner($user, $book);
        $this->denyIfPublished($book);

        $book->delete();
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
