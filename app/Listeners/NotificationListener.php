<?php

namespace App\Listeners;

use App\Events\BookPublished;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class NotificationListener implements ShouldQueue
{
    public function handle(BookPublished $event): void
    {
        Log::info('NotificationListener: Book published, notification queued.', [
            'book_id'      => $event->book->id,
            'title'        => $event->book->title,
            'published_at' => $event->book->published_at,
        ]);
    }
}
