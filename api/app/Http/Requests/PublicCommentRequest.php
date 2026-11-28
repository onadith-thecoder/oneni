<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the policy checks that the post is on the dashboard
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
                    ->where('visibility', 'public')
                    ->whereNull('parent_id'),
            ],
        ];
    }
}