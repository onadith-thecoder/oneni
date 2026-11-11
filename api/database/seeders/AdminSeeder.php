<?php

namespace Database\Seeders;

use App\Models\{Role, User};
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if (! $email || ! $password || strlen($password) < 12)
            {
                throw new \RuntimeException('Set ADMIN_EMAIL and a 12+ character ADMIN_PASSWORD in .env');
            }

        User::unguarded(fn () => User::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'role_id' => Role::where('name', 'admin')->value('id'),
                'first_name' => 'Venuka',
                'last_name' => 'Onadith',
                'password' => $password, // hashed by the model cast
                'institution_name' => 'ONENI Platform',
                'institution_type' => 'company',
                'account_status' => 'approved',
                'email_verified_at' => now(),
                'consent_accepted_at' => now(),
            ]
        ));
    }
}
