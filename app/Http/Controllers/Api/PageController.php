<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PageRequest;
use App\Models\Chapter;
use App\Models\Page;
use App\Services\PageService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class PageController extends Controller
{
    public function __construct(private readonly PageService $pageService) {}

    public function index(Chapter $chapter): JsonResponse
    {
        $pages = $chapter->pages()->orderBy('page_number')->paginate(50);

        return response()->json($pages);
    }

    public function store(PageRequest $request, Chapter $chapter): JsonResponse
    {
        try {
            $page = $this->pageService->create(auth('api')->user(), $chapter, $request->validated());
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Page created.', 'page' => $page], 201);
    }

    public function update(PageRequest $request, Page $page): JsonResponse
    {
        try {
            $page = $this->pageService->update(auth('api')->user(), $page, $request->validated());
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Page updated.', 'page' => $page]);
    }

    public function destroy(Page $page): JsonResponse
    {
        try {
            $this->pageService->delete(auth('api')->user(), $page);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Page deleted.']);
    }
}
