<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * One JSON shape for every API reply (from mini-crm): {success, message, data, errors}. Errors thrown by Laravel
 * (401, 403, 404, 422...) are given the same shape in bootstrap/app.php.
 */
trait ApiResponse
{
    protected function success(mixed $data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        return self::envelope(true, $message, $data, null, $code);
    }

    protected function created(mixed $data = null, string $message = 'Created.'): JsonResponse
    {
        return self::envelope(true, $message, $data, null, 201);
    }

    protected function failure(string $message, int $code, ?array $errors = null): JsonResponse
    {
        return self::envelope(false, $message, null, $errors, $code);
    }

    public static function envelope(bool $success, string $message, mixed $data, ?array $errors, int $code): JsonResponse
    {
        return response()->json(['success' => $success, 'message' => $message, 'data' => $data, 'errors' => $errors], $code);
    }
}
