<?php

namespace Database\Seeders;

use App\Models\{Role, User, Room, RoomApprovedEmail};
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
public function run(): void
    {
        $password = env('DEMO_PASSWORD');
        if (! $password || strlen($password) < 12) {
            throw new \RuntimeException('Set a 12+ character DEMO_PASSWORD in .env');
        }
        $role = fn (string $n) => Role::where('name', $n)->value('id');

        $make = fn (string $r, string $first, string $last, string $inst, string $type, string $status) =>
            User::unguarded(fn () => User::updateOrCreate(
                ['email' => strtolower($first) . '@oneni.test'],
                [
                    'role_id' => $role($r), 'first_name' => $first, 'last_name' => $last,
                    'password' => $password, 'institution_name' => $inst, 'institution_type' => $type,
                    'account_status' => $status, 'email_verified_at' => now(), 'consent_accepted_at' => now(),
                ]
            ));

        $sup = $make('supervisor', 'Kamal', 'Silva', 'Demo University', 'university', 'approved');
        $nimal = $make('student', 'Nimal', 'Perera', 'Demo University', 'university', 'approved');
        $make('student', 'Sithmi', 'Fernando', 'Demo University', 'university', 'approved');
        $make('student', 'Dilan', 'Jayasuriya', 'Demo School', 'school', 'pending');
        $make('industry_expert', 'Ruwan', 'Dias', 'Demo Tech Ltd', 'company', 'approved');

        $room = Room::unguarded(fn () => Room::updateOrCreate(
            ['room_code' => 'DEMO2026AB'],
            ['supervisor_id' => $sup->id, 'name' => 'Research Basics', 'institute' => 'Demo University',
            'batch' => '2026', 'subject' => 'Research Methods', 'status' => 'active']
        ));

        foreach (['nimal@oneni.test', 'sithmi@oneni.test', 'later@oneni.test'] as $mail) {
            RoomApprovedEmail::unguarded(fn () => RoomApprovedEmail::firstOrCreate(['room_id' => $room->id, 'email' => $mail]));
        }
        $room->members()->syncWithoutDetaching([$nimal->id]);
    }
}
