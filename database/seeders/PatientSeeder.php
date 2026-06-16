<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        Patient::create([
            'mr_number' => 'MR-2026-0001',
            'name' => 'John Doe',
            'date_of_birth' => '1985-03-15',
            'gender' => 'Male',
            'phone' => '+1-555-0101',
        ]);

        Patient::create([
            'mr_number' => 'MR-2026-0002',
            'name' => 'Jane Smith',
            'date_of_birth' => '1990-07-22',
            'gender' => 'Female',
            'phone' => '+1-555-0102',
        ]);

        Patient::create([
            'mr_number' => 'MR-2026-0003',
            'name' => 'Robert Johnson',
            'date_of_birth' => '1978-11-02',
            'gender' => 'Male',
            'phone' => '+1-555-0103',
        ]);
    }
}
