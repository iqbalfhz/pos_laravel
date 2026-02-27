<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::create([
            'name' => 'Tangcity Mall',
            'code' => 'TCM',
            'address' => 'Jl. Gatot Subroto, Tangerang',
            'phone' => '021-12345678',
            'is_active' => true,
        ]);
    }
}
