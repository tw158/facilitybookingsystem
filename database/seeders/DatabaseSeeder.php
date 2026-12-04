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
        User::updateOrCreate(['email' => 'admin@tarumt.edu.my'], [
            'name' => 'System Administrator', 'university_id' => 'ADMIN001', 'phone' => '0000000000',
            'password' => 'Password123!', 'role' => 'admin', 'status' => 'active',
        ]);
        foreach ([['Discussion Room A','Discussion room',8,'Block A Level 2'],['Seminar Room 1','Seminar room',40,'Block B Level 1'],['Sports Hall','Sports facility',120,'Sports Complex']] as [$name,$type,$capacity,$location]) {
            Facility::updateOrCreate(['name'=>$name], compact('type','capacity','location'));
        }
    }
}
