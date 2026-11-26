<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class JoinRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['room_code' => Str::upper(trim((string) $this->input('room_code')))]);
    }

    public function rules(): array
    {
        return ['room_code' => ['required', 'string', 'max:12']];
    }
}