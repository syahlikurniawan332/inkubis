<?php

namespace App\Support;

use App\Models\FormPendaftaran;
use App\Models\InkubisRegistrationAssessment;
use Illuminate\Support\Collection;

class RegistrationSelectionSummary
{
    public static function calculate(FormPendaftaran $registration): array
    {
        $registration->loadMissing([
            'inkubis.selectionCriteria',
            'assessors:id,name,email',
            'assessments.assessor:id,name,email',
            'assessments.scores.criterion:id,inkubis_program_id,name,weight,active',
        ]);

        $criteria = $registration->inkubis?->selectionCriteria
            ?->where('active', true)->values() ?? collect();
        $weightTotal = round((float) $criteria->sum('weight'), 2);
        $criterionIds = $criteria->pluck('id');
        $submitted = $registration->assessments->whereNotNull('submitted_at')
            ->filter(function (InkubisRegistrationAssessment $assessment) use ($criterionIds) {
                $scoredIds = $assessment->scores->pluck('criterion_id');

                return $criterionIds->isNotEmpty() && $criterionIds->diff($scoredIds)->isEmpty();
            })->values();

        $assessmentRows = $submitted->map(function (InkubisRegistrationAssessment $assessment) use ($criteria, $weightTotal) {
            $weightedScore = self::weightedScore($assessment, $criteria, $weightTotal);

            return [
                'id' => $assessment->id,
                'assessor_id' => $assessment->assessor_id,
                'assessor' => $assessment->assessor?->name,
                'score' => $weightedScore,
                'notes' => $assessment->notes,
                'submitted_at' => $assessment->submitted_at?->format('d M Y, H:i'),
            ];
        });

        $assignedCount = $registration->assessors->count();
        $submittedCount = $submitted->count();
        $rubricReady = $criteria->isNotEmpty() && abs($weightTotal - 100) < 0.01;
        $complete = $rubricReady && $assignedCount > 0 && $submittedCount === $assignedCount;
        $finalScore = $submittedCount > 0
            ? round((float) $assessmentRows->avg('score'), 2)
            : null;

        $status = match (true) {
            $criteria->isEmpty() => 'rubric_missing',
            ! $rubricReady => 'rubric_incomplete',
            $assignedCount === 0 => 'assessor_missing',
            $submittedCount < $assignedCount => 'in_progress',
            default => 'ready',
        };

        return [
            'criteria_count' => $criteria->count(),
            'weight_total' => $weightTotal,
            'rubric_ready' => $rubricReady,
            'assigned_count' => $assignedCount,
            'submitted_count' => $submittedCount,
            'complete' => $complete,
            'status' => $status,
            'final_score' => $finalScore,
            'assessors' => $registration->assessors->map(fn ($assessor) => [
                'id' => $assessor->id,
                'name' => $assessor->name,
                'email' => $assessor->email,
                'submitted' => $submitted->contains('assessor_id', $assessor->id),
            ])->values(),
            'assessments' => $assessmentRows->values(),
        ];
    }

    private static function weightedScore(InkubisRegistrationAssessment $assessment, Collection $criteria, float $weightTotal): float
    {
        if ($weightTotal <= 0) {
            return 0;
        }

        $scores = $assessment->scores->keyBy('criterion_id');
        $total = $criteria->sum(function ($criterion) use ($scores) {
            $score = (float) ($scores->get($criterion->id)?->score ?? 0);

            return $score * (float) $criterion->weight;
        });

        return round((float) $total / $weightTotal, 2);
    }
}
