<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            // 'admin' is deliberately not allowed here
            'role' => ['required', Rule::in(['student', 'supervisor', 'industry_expert'])],
            'first_name' => ['required', 'string', 'max:60', 'regex:/^[\pL\s.\'-]+$/u'],
            'last_name' => ['required', 'string', 'max:60', 'regex:/^[\pL\s.\'-]+$/u'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:72', Password::defaults()],
            'institution_name' => ['required', 'string', 'max:255', 'not_regex:/[<>]/'],
            'institution_type' => ['required', Rule::in(['school', 'university', 'company'])],
            'consent' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $isExpert = $this->input('role') === 'industry_expert';
                $isCompany = $this->input('institution_type') === 'company';

                if ($isExpert !== $isCompany) {
                    $validator->errors()->add(
                        'institution_type',
                        $isExpert ? 'Industry experts must choose company.' : 'Only industry experts can choose company.'
                    );
                }
            },
        ];
    }
}