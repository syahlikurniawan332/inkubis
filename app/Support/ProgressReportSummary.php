<?php

namespace App\Support;

use App\Models\InkubisProgressReport;

class ProgressReportSummary
{
    public static function score(InkubisProgressReport $report): ?float
    {
        $report->loadMissing('values');
        $scored = $report->values->filter(fn ($value) => $value->target_value !== null && $value->actual_value !== null && (float) $value->weight > 0);
        $weight = (float) $scored->sum('weight');
        if ($weight <= 0) {
            return null;
        }

        $total = $scored->sum(fn ($value) => self::valueScore($value) * (float) $value->weight);

        return round((float) $total / $weight, 2);
    }

    public static function valueScore($value): float
    {
        $target = (float) $value->target_value;
        $actual = (float) $value->actual_value;
        if ($value->direction === 'completion' || $value->input_type === 'boolean') {
            return $actual >= max($target, 1) ? 100 : 0;
        }
        if ($value->direction === 'decrease') {
            if ($actual <= 0 || $actual <= $target) {
                return 100;
            }

            return round(min(100, ($target / $actual) * 100), 2);
        }
        if ($target <= 0) {
            return $actual > 0 ? 100 : 0;
        }

        return round(min(100, ($actual / $target) * 100), 2);
    }

    public static function serialize(InkubisProgressReport $report): array
    {
        $report->loadMissing(['values', 'evidences', 'validator:id,name']);

        return [
            'id' => $report->id,
            'period_type' => $report->period_type,
            'period_start' => $report->period_start->toDateString(),
            'period_end' => $report->period_end->toDateString(),
            'period_label' => $report->period_start->translatedFormat($report->period_type === 'monthly' ? 'F Y' : 'd M').' - '.$report->period_end->translatedFormat('d M Y'),
            'status' => $report->status,
            'achievement_summary' => $report->achievement_summary,
            'obstacles' => $report->obstacles,
            'next_plan' => $report->next_plan,
            'validation_notes' => $report->validation_notes,
            'validator' => $report->validator?->name,
            'submitted_at' => $report->submitted_at?->format('d M Y, H:i'),
            'validated_at' => $report->validated_at?->format('d M Y, H:i'),
            'score' => self::score($report),
            'values' => $report->values->sortBy('id')->map(fn ($value) => [
                'id' => $value->id,
                'indicator_id' => $value->inkubis_progress_indicator_id,
                'name' => $value->indicator_name,
                'category' => $value->category,
                'input_type' => $value->input_type,
                'unit' => $value->unit,
                'direction' => $value->direction,
                'weight' => (float) $value->weight,
                'target' => $value->target_value === null ? null : (float) $value->target_value,
                'actual' => $value->actual_value === null ? null : (float) $value->actual_value,
                'notes' => $value->notes,
                'score' => $value->target_value === null || $value->actual_value === null ? null : self::valueScore($value),
            ])->values(),
            'evidences' => $report->evidences->map(fn ($evidence) => [
                'id' => $evidence->id,
                'name' => $evidence->original_name,
                'mime' => $evidence->mime_type,
                'size' => round($evidence->file_size / 1024, 1).' KB',
            ])->values(),
        ];
    }
}
