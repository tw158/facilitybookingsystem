<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
/**
 * Author: Wong Tong Wei
 * Student ID: 25WMR09875
 * Module: User Management Module
 * Project: Facilities Booking System
 */

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $filters['search'] ?? '';
        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('university_id', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $input = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        DB::transaction(function () use ($request, $user, $input) {
            // Serialize changes affecting active administrators, then check fresh state.
            $admins = User::where('role', 'admin')->where('status', 'active')
                ->orderBy('id')->lockForUpdate()->get();
            abort_unless($admins->contains('id', $request->user()->id), 403);
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($target->id === $request->user()->id) {
                throw ValidationException::withMessages(['role' => 'You cannot change your own role or account status.']);
            }
            $target->role = $input['role'];
            $target->status = $input['status'];
            $target->save();

            // The default project uses database sessions. Remove a disabled user's sessions.
            if ($target->status === 'inactive' && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))->where('user_id', $target->id)->delete();
            }
        }, 3);

        return back()->with('success', 'Account permissions updated.');
    }
}

