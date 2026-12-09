<?php

namespace App\Support;

/** Signs the session-bound requester identity for Booking Management API calls. */
final class UserBookingProof
{
    public static function sign(int $userId, string $requestId, int $issuedAt, string $credential): string
    {
        return hash_hmac('sha256', "booking-history-v1|{$userId}|{$requestId}|{$issuedAt}", $credential);
    }
}
