<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/* centralized json api response helper */
class ResponseHelper
{
    /* return success json response */
    public static function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $statusCode = Response::HTTP_OK,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'status' => true,
            'message' => $message,
            'data' => $data,
        ];

        if (! empty($meta)) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $statusCode);
    }

    /* return error json response */
    public static function error(
        string $message = 'Something went wrong.',
        int $statusCode = Response::HTTP_BAD_REQUEST,
        mixed $errors = null
    ): JsonResponse {
        $payload = [
            'status' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $statusCode);
    }

    /* return 422 validation error */
    public static function validationError(
        array $errors,
        string $message = 'Validation failed.'
    ): JsonResponse {
        return self::error($message, Response::HTTP_UNPROCESSABLE_ENTITY, $errors);
    }

    /* return 401 unauthorized response */
    public static function unauthorized(string $message = 'Unauthorized access.'): JsonResponse
    {
        return self::error($message, Response::HTTP_UNAUTHORIZED);
    }

    /* return 403 forbidden response */
    public static function forbidden(string $message = 'You do not have permission to perform this action.'): JsonResponse
    {
        return self::error($message, Response::HTTP_FORBIDDEN);
    }

    /* return 404 not found response */
    public static function notFound(string $message = 'Resource not found.'): JsonResponse
    {
        return self::error($message, Response::HTTP_NOT_FOUND);
    }
}
