<?php

namespace App\Support;

use Illuminate\Support\Arr;

class FormalEvaluationTemplate
{
    public static function all(): array
    {
        return config('inkubis_evaluations.templates', []);
    }

    public static function get(string $key): ?array
    {
        $template = static::all()[$key] ?? null;

        return $template ? ['key' => $key, ...$template] : null;
    }

    public static function answers(string $key, ?array $saved = null): array
    {
        $saved ??= [];
        $answers = [];

        foreach (static::get($key)['sections'] ?? [] as $section) {
            foreach ($section['fields'] as $field) {
                if (Arr::has($saved, $field['key'])) {
                    $answers[$field['key']] = Arr::get($saved, $field['key']);
                } elseif ($field['type'] === 'repeater') {
                    $answers[$field['key']] = $field['default_rows'] ?? [];
                } elseif ($field['type'] === 'multiselect') {
                    $answers[$field['key']] = [];
                } else {
                    $answers[$field['key']] = '';
                }
            }
        }

        return $answers;
    }

    public static function sanitize(string $key, array $input): array
    {
        $clean = [];

        foreach (static::get($key)['sections'] ?? [] as $section) {
            foreach ($section['fields'] as $field) {
                $value = $input[$field['key']] ?? null;

                if ($field['type'] === 'repeater') {
                    $clean[$field['key']] = collect(is_array($value) ? $value : [])->take(25)->map(function ($row) use ($field) {
                        return collect($field['columns'])->mapWithKeys(function ($column) use ($row) {
                            return [$column['key'] => static::scalar($row[$column['key']] ?? null, $column)];
                        })->all();
                    })->filter(fn ($row) => collect($row)->contains(fn ($item) => $item !== null && $item !== ''))->values()->all();
                } elseif ($field['type'] === 'multiselect') {
                    $clean[$field['key']] = collect(is_array($value) ? $value : [])->intersect($field['options'] ?? [])->values()->all();
                } else {
                    $clean[$field['key']] = static::scalar($value, $field);
                }
            }
        }

        return $clean;
    }

    public static function completion(string $key, ?array $answers): int
    {
        $answers ??= [];
        $filled = 0;
        $total = 0;

        foreach (static::get($key)['sections'] ?? [] as $section) {
            foreach ($section['fields'] as $field) {
                $total++;
                $value = $answers[$field['key']] ?? null;
                $hasValue = is_array($value)
                    ? collect($value)->flatten()->contains(fn ($item) => $item !== null && $item !== '')
                    : $value !== null && $value !== '';
                $filled += $hasValue ? 1 : 0;
            }
        }

        return $total ? (int) round(($filled / $total) * 100) : 0;
    }

    private static function scalar(mixed $value, array $field): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (in_array($field['type'], ['number', 'currency', 'percentage'], true)) {
            return is_numeric($value) ? (float) $value : null;
        }

        if (isset($field['options']) && ! in_array($value, $field['options'], true)) {
            return null;
        }

        return mb_substr(trim((string) $value), 0, $field['type'] === 'textarea' ? 10000 : 1000);
    }
}
