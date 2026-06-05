<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\DocumentConversionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentConversionService $conversionService) {}

    public function upload(Request $request, Book $book): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:doc,docx', 'max:20480'],
        ]);

        try {
            $pages = $this->conversionService->convert(
                auth('api')->user(),
                $book,
                $request->file('file')
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'message'     => 'Document uploaded and converted.',
            'pages_count' => count($pages),
            'pages'       => $pages,
        ], 201);
    }
}
