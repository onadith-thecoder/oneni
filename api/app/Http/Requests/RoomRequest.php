<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role and ownership are checked by route middleware and the policy
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'institute' => ['required', 'string', 'max:150'],
            'batch' => ['required', 'string', 'max:50'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:100'],
        ];
    }
}