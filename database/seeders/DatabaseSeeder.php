<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Facility;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Create admin only when password is provided.
        $password = env('SEED_ADMIN_PASSWORD');
        $email = env('SEED_ADMIN_EMAIL', 'admin@example.test');

        if ($password && !User::where('email', $email)->exists()) {
            $admin = new User();

            $admin->name = 'System Administrator';
            $admin->email = $email;
            $admin->university_id = 'ADMIN001';
            $admin->phone = '0000000000';
            $admin->password = $password;
            $admin->role = 'admin';
            $admin->status = 'active';

            $admin->save();
        }

        // Create sample facilities if they do not exist.
        $facilities = [
            ['Discussion Room A', 'Discussion room', 8, 'Block A Level 2'],
            ['Seminar Room 1', 'Seminar room', 40, 'Block B Level 1'],
            ['Sports Hall', 'Sports facility', 120, 'Sports Complex'],
        ];

        foreach ($facilities as [$name, $type, $capacity, $location]) {
            Facility::firstOrCreate(
                ['name' => $name],
                compact('type', 'capacity', 'location')
            );
        }
    }
}
