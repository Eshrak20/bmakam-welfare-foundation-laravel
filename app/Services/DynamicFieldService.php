<?php

namespace App\Services;

use App\Models\DynamicFieldDefinition;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DynamicFieldService
{
    public function label(DynamicFieldDefinition $field, string $locale = 'en'): string
    {
        $labels = $field->labels ?? [];
        return $labels[$locale] ?? $labels['en'] ?? $field->internal_key;
    }

    public function isVisible(DynamicFieldDefinition $field, array $context = []): bool
    {
        if (! $field->is_active) {
            return false;
        }
        foreach ($field->conditional_rules ?? [] as $rule) {
            $otherKey = $rule['field'] ?? null;
            $operator = $rule['operator'] ?? 'equals';
            $expected = $rule['value'] ?? null;
            if (! $otherKey) {
                continue;
            }
            $actual = $context[$otherKey] ?? null;
            $visible = match ($operator) {
                'not_equals' => $actual != $expected,
                'in' => is_array($expected) && in_array($actual, $expected, true),
                'not_empty' => filled($actual),
                'empty' => blank($actual),
                default => $actual == $expected,
            };
            if (! $visible) {
                return false;
            }
        }
        return true;
    }

    public function rules(DynamicFieldDefinition $field, array $context = []): array
    {
        if (! $this->isVisible($field, $context)) {
            return ['nullable'];
        }
        $rules = [];
        $rules[] = $field->is_required ? 'required' : 'nullable';
        $rules[] = match ($field->field_type->value) {
            'text', 'textarea', 'radio', 'select' => 'string',
            'number' => 'numeric',
            'email' => 'email',
            'phone' => 'string',
            'date' => 'date',
            'checkbox' => 'boolean',
            'file_upload', 'image_upload' => 'file',
            'url' => 'url',
            'rich_text' => 'string',
            'multi_select' => 'array',
            default => 'string',
        };
        if ($field->min_value !== null) {
            $rules[] = $field->field_type->value === 'number'
                ? 'min:'.rtrim(rtrim((string) $field->min_value, '0'), '.')
                : 'min:'.$field->min_value;
        }
        if ($field->max_value !== null) {
            $rules[] = $field->field_type->value === 'number'
                ? 'max:'.rtrim(rtrim((string) $field->max_value, '0'), '.')
                : 'max:'.$field->max_value;
        }
        foreach ($field->options as $option) {
            $options ??= [];
            $options[] = $option->internal_value;
        }
        if (isset($options)) {
            $rules[] = Rule::in($options);
        }
        if (is_array($field->validation_rules)) {
            foreach ($field->validation_rules as $rule) {
                if (is_string($rule) && $rule !== '') {
                    $rules[] = $rule;
                }
            }
        }
        return $rules;
    }

    public function validate(array $values, string $entityType, ?int $categoryId = null): array
    {
        $fields = DynamicFieldDefinition::query()
            ->where('entity_type', $entityType)
            ->where('is_active', true)
            ->where(fn ($query) => $categoryId === null
                ? $query->whereNull('category_id')
                : $query->whereNull('category_id')->orWhere('category_id', $categoryId))
            ->with('options')
            ->get();
        $rules = [];
        foreach ($fields as $field) {
            $rules[$field->internal_key] = $this->rules($field, $values);
        }
        return Validator::make($values, $rules)->validate();
    }
}
