<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\WorkflowService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WorkflowController extends Controller
{
    public function __construct(private readonly WorkflowService $workflowService) {}

    public function submit(Book $book): JsonResponse
    {
        try {
            $book = $this->workflowService->submit(auth('api')->user(), $book);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }

        return response()->json(['message' => 'Book submitted for review.', 'book' => $book]);
    }

    public function approve(Book $book): JsonResponse
    {
        try {
            $book = $this->workflowService->approve(auth('api')->user(), $book);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }

        return response()->json(['message' => 'Book approved.', 'book' => $book]);
    }

    public function reject(Request $request, Book $book): JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string']]);

        try {
            $book = $this->workflowService->reject(auth('api')->user(), $book, $request->input('reason'));
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }

        return response()->json(['message' => 'Book rejected, moved back to draft.', 'book' => $book]);
    }

    public function publish(Book $book): JsonResponse
    {
        try {
            $book = $this->workflowService->publish(auth('api')->user(), $book);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }

        return response()->json(['message' => 'Book published.', 'book' => $book]);
    }
}
