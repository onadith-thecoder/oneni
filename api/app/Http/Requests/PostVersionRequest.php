<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // membership and ownership are checked by the policies
    }

    public function rules(): array
    {
        $editing = $this->route('post') !== null;
        $files = $editing ? 'sometimes' : 'required';

        return [
            'title' => ['required', 'string', 'max:150', 'not_regex:/<[^>]*>/'],
            'short_description' => ['required', 'string', 'max:1000', 'not_regex:/<[^>]*>/'],
            'images' => [$files, 'array', 'min:1', 'max:3'],
            'images.*' => [
                'file', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png',
                'max:3072', 'dimensions:max_width=6000,max_height=6000',
            ],
            'abstract' => [$files, 'file', 'mimes:pdf,doc,docx', 'extensions:pdf,doc,docx', 'max:5120'],
        ];
    }
}