<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /** Used for the account owner's own data. Other people's data gets a separate, email-free resource later. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'display_name' => $this->display_name,
            'email' => $this->email,
            'role' => $this->role?->name,
            'account_status' => $this->account_status,
            'rejection_reason' => $this->account_status === 'rejected' ? $this->rejection_reason : null,
            'email_verified' => $this->email_verified_at !== null,
            'institution_name' => $this->institution_name,
            'institution_type' => $this->institution_type,
            'age_declaration' => $this->age_declaration,
            'guardian_consented' => $this->guardianConsent?->consented_at !== null,
        ];
    }
}