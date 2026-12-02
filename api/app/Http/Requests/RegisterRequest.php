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
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'guardian_email' => Str::lower(trim((string) $this->input('guardian_email'))),
        ]);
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

            // Privacy (PDPA Schedule III: consent must be clear, separate and provable)
            'consent' => ['accepted'],                 // privacy policy
            'consent_files' => ['accepted'],           // documents and video seen by the admin only
            'policy_version' => ['required', Rule::in([config('privacy.policy_version')])],
            'age_declaration' => ['required', Rule::in(['16_or_over', 'under_16'])],

            // Only checked (and only kept) for under-16 users
            'guardian_name' => ['exclude_unless:age_declaration,under_16', 'required', 'string', 'max:120', 'regex:/^[\pL\s.\'-]+$/u'],
            'guardian_email' => ['exclude_unless:age_declaration,under_16', 'required', 'email:rfc', 'max:255', 'different:email'],
        ];
    }

    public function messages(): array
    {
        return [
            'consent.accepted' => 'You must accept the Privacy Policy to register.',
            'consent_files.accepted' => 'You must agree that your documents and video are viewed by the admin only.',
            'policy_version.in' => 'The Privacy Policy was updated. Please reload the page and read the latest version.',
            'guardian_email.different' => 'The guardian email must be different from your own email.',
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

                if ($this->input('age_declaration') === 'under_16' && $this->input('role') !== 'student') {
                    $validator->errors()->add('age_declaration', 'Only students can register as under 16.');
                }
            },
        ];
    }
}