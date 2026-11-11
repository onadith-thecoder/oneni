<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'supervisor', 'student', 'industry_expert'] as $name) {
            Role::firstOrCreate(['name' => $name]);
        }
    }
}
