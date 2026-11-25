<?php

namespace App\Support;

use App\Models\User;

class DocumentRules
{
    /** @return array{required: string[], any_of: string[], allowed: string[]} */
    public static function for(User $user): array
    {
        $role = $user->role?->name;

        if ($role === 'supervisor') {
            $required = $user->institution_type === 'school'
                ? ['national_id', 'teaching_appointment_letter']
                : ['university_id', 'appointment_letter'];

            return ['required' => $required, 'any_of' => [], 'allowed' => $required];
        }

        if ($role === 'student') {
            $anyOf = ['university_id', 'course_letter', 'institution_letter'];

            return ['required' => [], 'any_of' => $anyOf, 'allowed' => $anyOf];
        }

        if ($role === 'industry_expert') {
            return ['required' => ['job_appointment_letter'], 'any_of' => [], 'allowed' => ['job_appointment_letter']];
        }

        return ['required' => [], 'any_of' => [], 'allowed' => []];
    }

    public static function isComplete(User $user): bool
    {
        $rules = self::for($user);
        $have = $user->documents()->pluck('doc_type')->all();

        if (array_diff($rules['required'], $have)) {
            return false;
        }
        if ($rules['any_of'] && ! array_intersect($rules['any_of'], $have)) {
            return false;
        }

        return (bool) ($rules['required'] || $rules['any_of']);
    }
}