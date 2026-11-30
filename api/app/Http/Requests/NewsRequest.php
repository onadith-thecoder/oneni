<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route allows admins only
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150', 'not_regex:/<[^>]*>/'],
            'summary' => ['required', 'string', 'min:10', 'max:300', 'not_regex:/<[^>]*>/'],
            'body' => ['required', 'string', 'min:10', 'max:5000', 'not_regex:/<[^>]*>/'],
        ];
    }
}