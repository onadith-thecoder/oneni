<?php

namespace Tests\Concerns;

use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesRooms
{
    /** Switches the logged-in user between requests inside one test. */
    protected function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    protected function makeRoom(User $supervisor, array $attrs = []): Room
    {
        return Room::forceCreate(array_merge([
            'supervisor_id' => $supervisor->id,
            'name' => 'Biology Research',
            'institute' => 'Demo School',
            'batch' => '2026',
            'class_name' => null,
            'subject' => 'Biology',
            'room_code' => strtoupper(Str::random(10)),
            'status' => 'active',
        ], $attrs));
    }
}