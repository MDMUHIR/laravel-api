<?php

namespace App\Exceptions;

<<<<<<< HEAD
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
=======
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
use Throwable;

class Handler extends ExceptionHandler
{
<<<<<<< HEAD
=======
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

<<<<<<< HEAD
    public function register(): void
    {
        $this->renderable(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => $e->validator->errors()->first() ?: 'The given data was invalid.',
                    'errors' => $e->errors(),
                    'data' => [],
                ], 422);
            }
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof AuthenticationException) {
                return response()->json(['status' => false, 'message' => 'Unauthenticated', 'data' => []], 401);
            }
            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return response()->json(['status' => false, 'message' => 'Resource not found', 'data' => []], 404);
            }
            if ($e instanceof HttpExceptionInterface) {
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage() ?: 'Request failed',
                    'data' => [],
                ], $e->getStatusCode(), $e->getHeaders());
            }

            return null; // fall back to default (debug page or generic 500 JSON)
=======
    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        });
    }
}
