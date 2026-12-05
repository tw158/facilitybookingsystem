<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Facility;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // An explicit password is required for a new admin. Re-running seeds never changes an existing account.
        if ($password = env('SEED_ADMIN_PASSWORD')) {
            User::firstOrCreate(['email' => env('SEED_ADMIN_EMAIL', 'admin@example.test')], [
                'name' => 'System Administrator', 'university_id' => 'ADMIN001', 'phone' => '0000000000',
                'password' => $password, 'role' => 'admin', 'status' => 'active',
            ]);
        }
        foreach ([['Discussion Room A','Discussion room',8,'Block A Level 2'],['Seminar Room 1','Seminar room',40,'Block B Level 1'],['Sports Hall','Sports facility',120,'Sports Complex']] as [$name,$type,$capacity,$location]) {
            Facility::firstOrCreate(['name'=>$name], compact('type','capacity','location'));
        }
    }
}
