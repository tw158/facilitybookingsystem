<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:promote-admin {email}', function () {
    $user = User::where('email', Str::lower($this->argument('email')))->first();
    if (!$user || $user->status !== 'active') {
        $this->error('Register an active account first.');
        return 1;
    }
    if (!$this->confirm('Grant administrator permissions to this existing account?')) {
        $this->info('No changes made.');
        return 0;
    }
    $user->role = 'admin';
    $user->save();
    $this->info('Administrator permissions granted.');
    return 0;
})->purpose('Grant administrator permissions to a verified existing account (local operator only)');
