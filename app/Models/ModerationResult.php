<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModerationResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'passed',
        'flags',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'passed'     => 'boolean',
            'flags'      => 'array',
            'checked_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
