<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreApprovedEmailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $emails = $this->input('emails');

        if (is_array($emails)) {
            $this->merge(['emails' => array_map(
                fn ($e) => is_string($e) ? Str::lower(trim($e)) : $e,
                $emails
            )]);
        }
    }

    public function rules(): array
    {
        return [
            'emails' => ['required', 'array', 'min:1', 'max:200'],
            'emails.*' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}