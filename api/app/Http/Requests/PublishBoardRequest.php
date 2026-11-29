<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class PublishBoardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks that this is the room's supervisor
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
            'entries' => ['required', 'array', 'min:1', 'max:10'],
            'entries.*.post_id' => ['required', 'integer', 'distinct'],
            'entries.*.rank' => ['required', 'integer', 'min:1', 'max:10', 'distinct'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return; // basic rules failed, nothing more to check
            }

            $ranks = collect($this->input('entries'))->pluck('rank')->map(fn ($r) => (int) $r)->sort()->values()->all();
            if ($ranks !== range(1, count($ranks))) {
                $v->errors()->add('entries', 'Ranks must be 1, 2, 3 and so on, with no gaps.');
            }

            $month = Carbon::createFromFormat('!Y-m', $this->input('month'));
            if ($month->greaterThan(now()->startOfMonth())) {
                $v->errors()->add('month', 'A board cannot be published for a future month.');
            }
        }];
    }
}