<?php
namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class InterfaceResponse
{
    public static function make(Request $request, string $status, int $httpStatus, string $message, ?array $data = null): JsonResponse
    {
        $requestId = $request->query('requestID');
        return response()->json([
            'status' => $status,
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => is_string($requestId) && Str::isUuid($requestId) ? $requestId : null,
            'message' => $message,
            'data' => $data,
        ], $httpStatus)->header('Cache-Control', 'no-store');
    }
}

