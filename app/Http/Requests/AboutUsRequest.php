<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AboutUsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $requiredTranslations = ['title.en', 'description.en', 'mission_title.en', 'mission_description.en', 'vision_title.en', 'vision_description.en'];
        $rules = [];
        foreach ($requiredTranslations as $field) {
            $rules[$field] = ['required', 'string', 'max:5000'];
        }
        foreach (['title', 'description', 'mission_title', 'mission_description', 'vision_title', 'vision_description'] as $field) {
            $rules["{$field}.en"] = array_merge($rules["{$field}.en"], ['max:5000']);
            $rules["{$field}.bn"] = ['nullable', 'string', 'max:5000'];
            $rules["{$field}.ar"] = ['nullable', 'string', 'max:5000'];
        }
        $rules['main_image'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        $rules['is_published'] = ['sometimes', 'boolean'];
        $rules['published_at'] = ['nullable', 'date'];

        return $rules;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422));
    }
}
