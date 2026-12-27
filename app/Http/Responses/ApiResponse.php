<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ApiResponse
{
    /**
     * Sukses response dengan data.
     */
    public static function success(
        mixed $data = null,
        string $message = 'Success',
        int $status = SymfonyResponse::HTTP_OK,
        array $meta = [],
        array $headers = []
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
            'meta' => array_merge([
                'timestamp' => now()->toISOString(),
            ], $meta),
        ], $status, $headers);
    }

    /**
     * Error response dengan format standar.
     */
    public static function error(
        string $message,
        int $status = SymfonyResponse::HTTP_BAD_REQUEST,
        array $errors = [],
        array $meta = [],
        array $headers = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
            'meta' => array_merge([
                'timestamp' => now()->toISOString(),
            ], $meta),
        ], $status, $headers);
    }

    /**
     * Created response (201).
     */
    public static function created(
        mixed $data = null,
        string $message = 'Created',
        array $meta = [],
        array $headers = []
    ): JsonResponse {
        return self::success($data, $message, SymfonyResponse::HTTP_CREATED, $meta, $headers);
    }

    /**
     * Validasi error response (422).
     */
    public static function validationError(array $errors, string $message = 'Validasi gagal'): JsonResponse
    {
        return self::error($message, SymfonyResponse::HTTP_UNPROCESSABLE_ENTITY, $errors);
    }

    /**
     * Unauthorized response (401).
     */
    public static function unauthorized(string $message = 'Tidak terautentikasi'): JsonResponse
    {
        return self::error($message, SymfonyResponse::HTTP_UNAUTHORIZED);
    }

    /**
     * Forbidden response (403).
     */
    public static function forbidden(string $message = 'Tidak diizinkan'): JsonResponse
    {
        return self::error($message, SymfonyResponse::HTTP_FORBIDDEN);
    }

    /**
     * Not found response (404).
     */
    public static function notFound(string $message = 'Tidak ditemukan'): JsonResponse
    {
        return self::error($message, SymfonyResponse::HTTP_NOT_FOUND);
    }

    /**
     * Rate limited response (429).
     */
    public static function rateLimited(int $retryAfter): JsonResponse
    {
        return self::error('Terlalu banyak permintaan.', SymfonyResponse::HTTP_TOO_MANY_REQUESTS, [], [], [
            'Retry-After' => (string) $retryAfter,
        ]);
    }

    /**
     * Internal server error response (500).
     */
    public static function serverError(string $message = 'Terjadi kesalahan pada server'): JsonResponse
    {
        return self::error($message, SymfonyResponse::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * No content response (204).
     */
    public static function noContent(): JsonResponse
    {
        return response()->json(null, SymfonyResponse::HTTP_NO_CONTENT);
    }
}
