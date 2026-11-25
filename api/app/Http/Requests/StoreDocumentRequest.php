<?php

namespace App\Http\Requests;

use App\Support\DocumentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    /** Only pending or rejected users may upload. */
    public function authorize(): bool
    {
        return in_array($this->user()?->account_status, ['pending', 'rejected'], true);
    }

    public function rules(): array
    {
        return [
            'doc_type' => ['required', Rule::in(DocumentRules::for($this->user())['allowed'])],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}