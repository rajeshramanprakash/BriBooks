<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Page;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class PageService
{
    public function create(User $user, Chapter $chapter, array $data): Page
    {
        $this->authorizeOwner($user, $chapter);
        $this->denyIfPublished($chapter);

        $maxPage = $chapter->pages()->max('page_number') ?? 0;

        return $chapter->pages()->create([
            'content'     => $data['content'],
            'page_number' => $data['page_number'] ?? $maxPage + 1,
        ]);
    }

    public function update(User $user, Page $page, array $data): Page
    {
        $this->authorizeOwner($user, $page->chapter);
        $this->denyIfPublished($page->chapter);

        $page->update(array_filter([
            'content'     => $data['content'] ?? null,
            'page_number' => $data['page_number'] ?? null,
        ], fn($v) => $v !== null));

        return $page->fresh();
    }

    public function delete(User $user, Page $page): void
    {
        $this->authorizeOwner($user, $page->chapter);
        $this->denyIfPublished($page->chapter);

        $page->delete();
    }

    private function authorizeOwner(User $user, Chapter $chapter): void
    {
        if ($chapter->book->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this book.');
        }
    }

    private function denyIfPublished(Chapter $chapter): void
    {
        if ($chapter->book->isPublished()) {
            throw new AuthorizationException('Published books are read-only.');
        }
    }
}
