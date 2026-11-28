<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RepostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:200', 'not_regex:/<[^>]*>/']];
    }
}