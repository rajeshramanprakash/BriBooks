<?php

namespace App\Listeners;

use App\Events\BookSubmitted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class ModerationListener implements ShouldQueue
{
    public function handle(BookSubmitted $event): void
    {
        Log::info('ModerationListener: Book submitted for moderation.', [
            'book_id' => $event->book->id,
            'title'   => $event->book->title,
        ]);
    }
}
