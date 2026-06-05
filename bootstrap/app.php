<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $jsonError = fn (string $message, int $status, array $extra = []): JsonResponse =>
            response()->json(array_merge(['status' => 'error', 'message' => $message], $extra), $status);

        $exceptions->render(function (AuthenticationException $e) use ($jsonError) {
            return $jsonError('Unauthenticated. Please login first.', 401);
        });

        $exceptions->render(function (TokenExpiredException $e) use ($jsonError) {
            return $jsonError('Token has expired. Please login again.', 401);
        });

        $exceptions->render(function (TokenInvalidException $e) use ($jsonError) {
            return $jsonError('Token is invalid.', 401);
        });

        $exceptions->render(function (JWTException $e) use ($jsonError) {
            return $jsonError('Token error: ' . $e->getMessage(), 401);
        });

        $exceptions->render(function (ValidationException $e) use ($jsonError) {
            return $jsonError('Validation failed.', 422, ['errors' => $e->errors()]);
        });

        $exceptions->render(function (HttpException $e) use ($jsonError) {
            return $jsonError($e->getMessage() ?: 'HTTP error.', $e->getStatusCode());
        });

    })->create();
