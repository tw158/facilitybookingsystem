<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\InterfaceResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
/**
 * Author: Wong Tong Wei
 * Student ID: 25WMR09875
 * Module: User Management Module
 * Project: Facilities Booking System
 */
class UserInfoController extends Controller
{
    public function show(Request $request, string $userId)
    {
        if (!in_array($request->attributes->get('service_module'), ['booking', 'approval'], true)) {
            return InterfaceResponse::make($request, 'F', 403, 'This module is not authorised.');
        }

        $validator = Validator::make([
            'userId' => $userId,
            'requestID' => $request->query('requestID'),
        ], ['userId' => ['required', 'integer', 'min:1'], 'requestID' => ['required', 'uuid']]);
        if ($validator->fails()) {
            return InterfaceResponse::make($request, 'F', 422, 'A valid userId and UUID requestID are required.');
        }

        $user = User::find($userId);
        if (!$user) {
            return InterfaceResponse::make($request, 'F', 404, 'User not found.');
        }

        return InterfaceResponse::make($request, 'S', 200, 'User found.', [
            'userId' => $user->id,
            'universityId' => $user->university_id,
            'userName' => $user->name,
            'role' => $user->role,
            'accountStatus' => $user->status,
        ]);
    }
}

