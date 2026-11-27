<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'between:0,10'],
            'feedback' => ['nullable', 'string', 'max:1000', 'not_regex:/<[^>]*>/'],
        ];
    }
}