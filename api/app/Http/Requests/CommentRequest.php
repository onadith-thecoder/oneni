<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // access is checked by the policy
    }

    public function rules(): array
    {
        $post = $this->route('post');

        return [
            'body' => ['required', 'string', 'max:1000', 'not_regex:/<[^>]*>/'],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('comments', 'id')
                    ->where('post_id', $post->id)
                    ->where('visibility', 'room')
                    ->whereNull('parent_id'),
            ],
        ];
    }
}