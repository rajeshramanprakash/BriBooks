<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChapterRequest;
use App\Models\Book;
use App\Models\Chapter;
use App\Services\ChapterService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class ChapterController extends Controller
{
    public function __construct(private readonly ChapterService $chapterService) {}

    public function index(Book $book): JsonResponse
    {
        $chapters = $book->chapters()->withCount('pages')->orderBy('order_index')->paginate(50);

        return response()->json($chapters);
    }

    public function store(ChapterRequest $request, Book $book): JsonResponse
    {
        try {
            $chapter = $this->chapterService->create(auth('api')->user(), $book, $request->validated());
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Chapter created.', 'chapter' => $chapter], 201);
    }

    public function update(ChapterRequest $request, Chapter $chapter): JsonResponse
    {
        try {
            $chapter = $this->chapterService->update(auth('api')->user(), $chapter, $request->validated());
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Chapter updated.', 'chapter' => $chapter]);
    }

    public function destroy(Chapter $chapter): JsonResponse
    {
        try {
            $this->chapterService->delete(auth('api')->user(), $chapter);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Chapter deleted.']);
    }
}
