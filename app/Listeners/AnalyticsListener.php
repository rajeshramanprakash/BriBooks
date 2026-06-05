<?php

namespace App\Listeners;

use App\Events\BookCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class AnalyticsListener implements ShouldQueue
{
    public function handle(BookCreated $event): void
    {
        Log::info('AnalyticsListener: New book created.', [
            'book_id' => $event->book->id,
            'user_id' => $event->book->user_id,
            'title'   => $event->book->title,
        ]);
    }
}
