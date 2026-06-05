<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookVersionController;
use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:api')->group(function () {
    // Auth
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Books
    Route::apiResource('books', BookController::class);

    // Book workflow
    Route::post('/books/{book}/submit', [WorkflowController::class, 'submit']);
    Route::post('/books/{book}/approve', [WorkflowController::class, 'approve']);
    Route::post('/books/{book}/reject', [WorkflowController::class, 'reject']);
    Route::post('/books/{book}/publish', [WorkflowController::class, 'publish']);

    // Book versions
    Route::get('/books/{book}/versions', [BookVersionController::class, 'index']);
    Route::post('/books/{book}/versions', [BookVersionController::class, 'store']);
    Route::get('/books/{book}/versions/{version}', [BookVersionController::class, 'show']);
    Route::post('/books/{book}/versions/{version}/rollback', [BookVersionController::class, 'rollback']);

    // Document upload
    Route::post('/books/{book}/upload', [DocumentController::class, 'upload']);

    // AI Analysis
    Route::post('/books/{book}/ai-summary', [AiController::class, 'analyze']);

    // Chapters
    Route::get('/books/{book}/chapters', [ChapterController::class, 'index']);
    Route::post('/books/{book}/chapters', [ChapterController::class, 'store']);
    Route::put('/chapters/{chapter}', [ChapterController::class, 'update']);
    Route::delete('/chapters/{chapter}', [ChapterController::class, 'destroy']);

    // Pages
    Route::get('/chapters/{chapter}/pages', [PageController::class, 'index']);
    Route::post('/chapters/{chapter}/pages', [PageController::class, 'store']);
    Route::put('/pages/{page}', [PageController::class, 'update']);
    Route::delete('/pages/{page}', [PageController::class, 'destroy']);
});
