<?php

namespace App\Http\Requests\Schooling;

use App\Services\Schooling\Phone;
use App\Support\InSchool;
use Illuminate\Foundation\Http\FormRequest;

/** Identity of a student. Only the name is required: a missing birth date never blocks a registration. */
class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'last_name' => 'required|string|max:255',
            'first_names' => 'required|string|max:255',
            'birth_date' => 'nullable|date|before:today|after:1920-01-01',
            'birth_note' => 'nullable|string|max:60',
            'birth_place' => 'nullable|string|max:255',
            'gender' => 'nullable|in:F,M',
            'nationality' => 'nullable|string|max:60',
            'id_type' => 'nullable|string|max:60',
            'id_number' => 'nullable|string|max:60',
            'phone' => ['nullable', 'string', 'max:30', Phone::rule()],
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'emergency_name' => 'nullable|string|max:255',
            'emergency_phone' => ['nullable', 'string', 'max:30', Phone::rule()],
            'application_id' => ['nullable', 'integer', InSchool::exists('applications')],
        ];
    }

    /** @return array<string, mixed> identity fields, phones in their stored form */
    public function identity(): array
    {
        $data = array_intersect_key($this->validated(), $this->rules());
        unset($data['application_id']);

        foreach (['phone', 'emergency_phone'] as $field) {
            if (! empty($data[$field])) {
                $data[$field] = Phone::normalize($data[$field]);
            }
        }

        return $data;
    }
}
