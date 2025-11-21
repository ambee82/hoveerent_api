<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Symfony\Component\Routing\Exception\RouteNotFoundException; // Correct import for RouteNotFoundException
use Illuminate\Auth\AuthenticationException;
class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
    public function render($request, Throwable $exception)
    {
        if ($exception instanceof RouteNotFoundException) {
            return response()->json([
                'status' => 'failed',
                'status_code' => 404,
                'message' => 'Route not found.'
            ], 404);
        }

        return parent::render($request, $exception);
    }
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        return $request->expectsJson()
            ? response()->json(['status' => 'error', 'status_code' => 400, 'message' => 'Unauthorized.'], 400)
            : response()->json(['status' => 'error', 'status_code' => 400, 'message' => 'Unauthorized.'], 400);
    }
}
