<?php

namespace App\Support;

use App\Models\InkubisFormalEvaluation;

class FormalEvaluationPresenter
{
    public static function make(InkubisFormalEvaluation $evaluation): array
    {
        $evaluation->loadMissing(['program:id,nama_program', 'tenant:id,user_id,nama_tenant', 'tenant.user:id,name,email', 'reviewer:id,name', 'evidences']);
        $template = FormalEvaluationTemplate::get($evaluation->template_key);

        return [
            'id' => $evaluation->id,
            'template_key' => $evaluation->template_key,
            'template' => $template,
            'phase' => $evaluation->phase,
            'status' => $evaluation->status,
            'baseline_start' => $evaluation->baseline_start?->toDateString(),
            'baseline_end' => $evaluation->baseline_end?->toDateString(),
            'evaluation_start' => $evaluation->evaluation_start?->toDateString(),
            'evaluation_end' => $evaluation->evaluation_end?->toDateString(),
            'answers' => FormalEvaluationTemplate::answers($evaluation->template_key, $evaluation->answers),
            'completion' => FormalEvaluationTemplate::completion($evaluation->template_key, $evaluation->answers),
            'main_findings' => $evaluation->main_findings,
            'obstacles' => $evaluation->obstacles,
            'follow_up' => $evaluation->follow_up,
            'conclusion' => $evaluation->conclusion,
            'review_notes' => $evaluation->review_notes,
            'submitted_at' => $evaluation->submitted_at?->format('d M Y, H:i'),
            'reviewed_at' => $evaluation->reviewed_at?->format('d M Y, H:i'),
            'finalized_at' => $evaluation->finalized_at?->format('d M Y, H:i'),
            'reviewer' => $evaluation->reviewer?->name,
            'program' => ['id' => $evaluation->program->id, 'name' => $evaluation->program->nama_program],
            'tenant' => [
                'id' => $evaluation->tenant->id,
                'name' => $evaluation->tenant->nama_tenant,
                'owner' => $evaluation->tenant->user?->name,
                'email' => $evaluation->tenant->user?->email,
            ],
            'evidences' => $evaluation->evidences->map(fn ($evidence) => [
                'id' => $evidence->id,
                'section_key' => $evidence->section_key,
                'label' => $evidence->label,
                'name' => $evidence->original_name,
                'mime' => $evidence->mime_type,
                'size' => round($evidence->file_size / 1024, 1).' KB',
            ])->values(),
        ];
    }
}
