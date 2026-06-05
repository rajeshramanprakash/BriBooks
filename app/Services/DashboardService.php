<?php

namespace App\Services;

use App\Models\User;

class DashboardService
{
    public function getAuthorDashboard(User $user): array
    {
        $books = $user->books()->withCount(['chapters', 'versions'])->latest()->get();

        $stats = [
            'total_books'     => $books->count(),
            'drafts'          => $books->where('status', 'draft')->count(),
            'submitted'       => $books->where('status', 'submitted')->count(),
            'under_review'    => $books->where('status', 'under_review')->count(),
            'approved'        => $books->where('status', 'approved')->count(),
            'published'       => $books->where('status', 'published')->count(),
        ];

        return [
            'user'  => $user->only(['id', 'name', 'email', 'role']),
            'stats' => $stats,
            'books' => $books,
        ];
    }
}
