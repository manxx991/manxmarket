<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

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

        // Endpoint /api/* selalu dibalas JSON. Request fetch() dengan body JSON
        // sering tidak mengirim "Accept: application/json", sehingga tanpa aturan
        // ini Laravel membalas redirect HTML dan klien gagal di resp.json()
        // ("Unexpected token '<'").
        $this->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->isJson() || $request->expectsJson();
        });
    }

    /**
     * Balasan validasi JSON menyertakan flag success agar cocok dengan
     * kontrak yang dibaca frontend.
     */
    protected function invalidJson($request, ValidationException $exception)
    {
        return response()->json([
            'success' => false,
            'message' => $exception->getMessage(),
            'errors' => $exception->errors(),
        ], $exception->status);
    }
}
