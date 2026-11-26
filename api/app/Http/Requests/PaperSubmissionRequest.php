<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaperSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $method = $this->input('method');
        $types = $method === 'zip' ? 'zip' : 'pdf,doc,docx';

        return [
            'method' => ['required', Rule::in(['attachment', 'zip', 'drive_link'])],
            'file' => [
                Rule::requiredIf(in_array($method, ['attachment', 'zip'], true)),
                'prohibited_if:method,drive_link',
                'file', 'mimes:'.$types, 'extensions:'.$types, 'max:10240',
            ],
            'drive_link' => [
                Rule::requiredIf($method === 'drive_link'),
                'prohibited_unless:method,drive_link',
                'url:https', 'max:500',
                'regex:#^https://(drive|docs)\.google\.com/#',
            ],
        ];
    }
}