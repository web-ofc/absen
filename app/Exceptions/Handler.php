<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

use Illuminate\Session\TokenMismatchException;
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
    // Handle CSRF token mismatch (419 error)
    if ($exception instanceof TokenMismatchException) {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sesi telah berakhir. Silakan refresh halaman.',
                'error' => 'token_mismatch',
                'redirect' => route('login')
            ], 419);
        }

        // Untuk request normal, redirect dengan pesan
        return redirect()->route('login')
            ->withErrors(['session' => 'Sesi telah berakhir untuk keamanan. Silakan login kembali.'])
            ->with('info', 'Jika hal ini terus terjadi, coba clear cache browser Anda.');
    }

    return parent::render($request, $exception);
}
}
