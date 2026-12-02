<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Casts\Attribute;

#[Fillable(['first_name', 'last_name', 'email', 'password',
'institution_name', 'institution_type', 'profile_photo_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'consent_accepted_at' => 'datetime',
            'deleted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
    public function documents()
    {
        return $this->hasMany(VerificationDocument::class);
    }
    public function ownedRooms()
    {
        return $this->hasMany(Room::class, 'supervisor_id');
    }
    public function joinedRooms()
    {
        return $this->belongsToMany(Room::class, 'room_members')->withPivot('joined_at');
    }
    public function posts()
    {
        return $this->hasMany(Post::class, 'author_id');
    }
    public function consents()
    {
        return $this->hasMany(ConsentRecord::class);
    }
    public function guardianConsent()
    {
        return $this->hasOne(GuardianConsent::class);
    }
    public function isMinor(): bool
    {
        return $this->age_declaration === 'under_16';
    }
    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => $this->first_name.' '.mb_substr($this->last_name, 0, 1).'.');
    }
}