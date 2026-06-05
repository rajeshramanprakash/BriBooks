<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookVersion;
use App\Services\VersionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookVersionController extends Controller
{
    public function __construct(private readonly VersionService $versionService) {}

    public function index(Book $book): JsonResponse
    {
        $versions = $book->versions()->with('creator:id,name,email')->get();

        return response()->json($versions);
    }

    public function store(Request $request, Book $book): JsonResponse
    {
        $request->validate(['label' => ['nullable', 'string', 'max:100']]);

        try {
            $version = $this->versionService->createSnapshot(
                auth('api')->user(),
                $book,
                $request->input('label')
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Version created.', 'version' => $version], 201);
    }

    public function show(Book $book, BookVersion $version): JsonResponse
    {
        abort_if($version->book_id !== $book->id, 404);

        return response()->json($version);
    }

    public function rollback(Book $book, BookVersion $version): JsonResponse
    {
        abort_if($version->book_id !== $book->id, 404);

        try {
            $book = $this->versionService->rollback(auth('api')->user(), $book, $version);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Book rolled back to version ' . $version->version_number, 'book' => $book]);
    }
}
