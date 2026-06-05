<?php

namespace App\Events;

use App\Models\Book;
use App\Models\ModerationResult;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ModerationPassed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Book $book,
        public readonly ModerationResult $result
    ) {}
}
