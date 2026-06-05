<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\AiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class AiController extends Controller
{
    public function __construct(private readonly AiService $aiService) {}

    public function analyze(Book $book): JsonResponse
    {
        $user = auth('api')->user();

        if ($book->user_id !== $user->id && !$user->isAdmin() && !$user->isReviewer()) {
            return response()->json(['message' => 'You do not have access to this book.'], 403);
        }

        try {
            $result = $this->aiService->analyze($book);
        } catch (RuntimeException $e) {
            return response()->json(['message' => 'AI analysis failed: ' . $e->getMessage()], 502);
        }

        return response()->json([
            'book_id'             => $book->id,
            'title'               => $book->title,
            'summary'             => $result['summary'],
            'tags'                => $result['tags'],
            'reading_level'       => $result['reading_level'],
            'writing_suggestions' => $result['writing_suggestions'],
        ]);
    }
}
