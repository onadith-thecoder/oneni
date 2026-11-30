<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks that this is the room's supervisor
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150', 'not_regex:/<[^>]*>/'],
            'type' => ['required', 'in:file,link'],
            'url' => ['required_if:type,link', 'nullable', 'url:https', 'max:255'],
            'file' => ['required_if:type,file', 'nullable', 'file', 'mimes:pdf,docx,pptx,xlsx,txt,png,jpg,jpeg', 'max:10240'],
        ];
    }
}