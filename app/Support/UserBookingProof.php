<?php

namespace App\Support;
/**
 * Author: Wong Tong Wei
 * Student ID: 25WMR09875
 * Module: User Management Module
 * Project: Facilities Booking System
 */

final class UserBookingProof
{
    public static function sign(int $userId, string $requestId, int $issuedAt, string $credential): string
    {
        return hash_hmac('sha256', "booking-history-v1|{$userId}|{$requestId}|{$issuedAt}", $credential);
    }
}
