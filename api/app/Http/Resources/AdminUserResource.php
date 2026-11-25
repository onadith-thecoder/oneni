<?php

namespace App\Http\Resources;

use App\Support\DocumentRules;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'role' => $this->role?->name,
            'institution_name' => $this->institution_name,
            'institution_type' => $this->institution_type,
            'account_status' => $this->account_status,
            'email_verified' => $this->email_verified_at !== null,
            'documents_complete' => DocumentRules::isComplete($this->resource),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($d) => [
                'id' => $d->id,
                'doc_type' => $d->doc_type,
                'status' => $d->status,
                'submitted_at' => $d->submitted_at,
            ])),
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at,
        ];
    }
}