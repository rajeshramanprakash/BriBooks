<?php

namespace App\Services;

use App\Events\BookApproved;
use App\Events\BookPublished;
use App\Events\BookSubmitted;
use App\Events\ModerationPassed;
use App\Models\Book;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class WorkflowService
{
    public function __construct(private readonly ModerationService $moderationService) {}

    public function submit(User $user, Book $book): Book
    {
        if (!$user->isAuthor() || $book->user_id !== $user->id) {
            throw new AuthorizationException('Only the book author can submit.');
        }

        if ($book->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only draft books can be submitted.']);
        }

        $moderation = $this->moderationService->moderate($book);

        if (!$moderation->passed) {
            throw ValidationException::withMessages([
                'moderation' => 'Book failed moderation: ' . implode(', ', array_merge(
                    $moderation->flags['profanity'] ?? [],
                    $moderation->flags['restricted_words'] ?? []
                )),
            ]);
        }

        event(new ModerationPassed($book, $moderation));

        $book->update(['status' => 'submitted']);
        event(new BookSubmitted($book));

        return $book->fresh();
    }

    public function approve(User $user, Book $book): Book
    {
        if (!$user->isReviewer()) {
            throw new AuthorizationException('Only reviewers can approve books.');
        }

        if ($book->status !== 'submitted') {
            throw ValidationException::withMessages(['status' => 'Only submitted books can be approved.']);
        }

        $book->update(['status' => 'approved']);
        event(new BookApproved($book));

        return $book->fresh();
    }

    public function reject(User $user, Book $book, ?string $reason = null): Book
    {
        if (!$user->isReviewer()) {
            throw new AuthorizationException('Only reviewers can reject books.');
        }

        if ($book->status !== 'submitted') {
            throw ValidationException::withMessages(['status' => 'Only submitted books can be rejected.']);
        }

        $book->update(['status' => 'draft']);

        return $book->fresh();
    }

    public function publish(User $user, Book $book): Book
    {
        if (!$user->isAdmin()) {
            throw new AuthorizationException('Only admins can publish books.');
        }

        if ($book->status !== 'approved') {
            throw ValidationException::withMessages(['status' => 'Only approved books can be published.']);
        }

        $book->update([
            'status'       => 'published',
            'published_at' => now(),
        ]);

        event(new BookPublished($book));

        return $book->fresh();
    }
}
