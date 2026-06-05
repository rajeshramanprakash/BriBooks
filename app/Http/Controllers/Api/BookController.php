<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    public function __construct(private readonly BookService $bookService) {}

    public function index(): JsonResponse
    {
        $books = $this->bookService->listForUser(auth('api')->user());

        return response()->json($books);
    }

    public function store(BookRequest $request): JsonResponse
    {
        $user = auth('api')->user();

        if (!$user->isAuthor()) {
            return response()->json(['message' => 'Only authors can create books.'], 403);
        }

        $book = $this->bookService->create($user, $request->validated());

        return response()->json(['message' => 'Book created.', 'book' => $book], 201);
    }

    public function show(Book $book): JsonResponse
    {
        $book->load(['author', 'chapters.pages']);

        return response()->json($book);
    }

    public function update(BookRequest $request, Book $book): JsonResponse
    {
        try {
            $book = $this->bookService->update(auth('api')->user(), $book, $request->validated());
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Book updated.', 'book' => $book]);
    }

    public function destroy(Book $book): JsonResponse
    {
        try {
            $this->bookService->delete(auth('api')->user(), $book);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Book deleted.']);
    }
}
