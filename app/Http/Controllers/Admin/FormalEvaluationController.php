<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InkubisFormalEvaluation;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Support\FormalEvaluationPresenter;
use App\Support\FormalEvaluationTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormalEvaluationController extends Controller
{
    public function index(Request $request)
    {
        $programId = $request->integer('program') ?: null;
        $status = $request->string('status')->toString();
        $templateKey = $request->string('template')->toString();
        $query = InkubisFormalEvaluation::with(['program:id,nama_program', 'tenant:id,user_id,nama_tenant', 'tenant.user:id,name,email'])
            ->latest('evaluation_start')->latest('id');

        if ($programId) {
            $query->where('inkubis_program_id', $programId);
        }
        if (in_array($status, ['draft', 'submitted', 'revision', 'finalized'], true)) {
            $query->where('status', $status);
        }
        if (FormalEvaluationTemplate::get($templateKey)) {
            $query->where('template_key', $templateKey);
        }

        $evaluations = $query->get();
        $programs = InkubisProgram::with(['tenants:id,inkubis_program_id,nama_tenant'])->orderByDesc('tanggal_penyelenggaraan')->get(['id', 'nama_program']);
        $templates = collect(FormalEvaluationTemplate::all())->map(fn ($template, $key) => [
            'key' => $key,
            'title' => $template['title'],
            'short_title' => $template['short_title'],
            'description' => $template['description'],
            'default_phase' => $template['default_phase'],
            'sections' => count($template['sections']),
        ])->values();

        return inertia('Admin/Evaluations/Index', [
            'programs' => $programs->map(fn ($program) => [
                'id' => $program->id,
                'name' => $program->nama_program,
                'tenants' => $program->tenants->map(fn ($tenant) => ['id' => $tenant->id, 'name' => $tenant->nama_tenant])->values(),
            ])->values(),
            'templates' => $templates,
            'filters' => ['program' => $programId, 'status' => $status, 'template' => $templateKey],
            'evaluations' => $evaluations->map(fn ($evaluation) => $this->summary($evaluation))->values(),
            'totals' => [
                'all' => InkubisFormalEvaluation::count(),
                'submitted' => InkubisFormalEvaluation::where('status', 'submitted')->count(),
                'revision' => InkubisFormalEvaluation::where('status', 'revision')->count(),
                'finalized' => InkubisFormalEvaluation::where('status', 'finalized')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', 'exists:inkubis_programs,id'],
            'tenant_id' => ['required', 'integer', 'exists:inkubis_tenants,id'],
            'template_key' => ['required', Rule::in(array_keys(FormalEvaluationTemplate::all()))],
            'phase' => ['required', 'string', 'max:80'],
            'baseline_start' => ['nullable', 'date'],
            'baseline_end' => ['nullable', 'date', 'after_or_equal:baseline_start'],
            'evaluation_start' => ['required', 'date'],
            'evaluation_end' => ['nullable', 'date', 'after_or_equal:evaluation_start'],
        ]);
        $tenant = InkubisTenant::whereKey($data['tenant_id'])->where('inkubis_program_id', $data['program_id'])->first();
        if (! $tenant) {
            throw ValidationException::withMessages(['tenant_id' => 'Tenant tidak terdaftar pada program yang dipilih.']);
        }

        $evaluation = new InkubisFormalEvaluation;
        $evaluation->forceFill([
            'inkubis_program_id' => $data['program_id'],
            'inkubis_tenant_id' => $data['tenant_id'],
            'template_key' => $data['template_key'],
            'phase' => $data['phase'],
            'baseline_start' => $data['baseline_start'] ?? null,
            'baseline_end' => $data['baseline_end'] ?? null,
            'evaluation_start' => $data['evaluation_start'],
            'evaluation_end' => $data['evaluation_end'] ?? null,
            'answers' => FormalEvaluationTemplate::answers($data['template_key']),
            'status' => 'draft',
            'opened_by' => $request->user()->id,
        ])->save();

        return redirect()->route('admin.evaluations.show', $evaluation)->with('success', 'Evaluasi formal berhasil dibuka untuk tenant.');
    }

    public function show(InkubisFormalEvaluation $evaluation)
    {
        return inertia('Admin/Evaluations/Show', [
            'evaluation' => FormalEvaluationPresenter::make($evaluation),
        ]);
    }

    public function update(Request $request, InkubisFormalEvaluation $evaluation)
    {
        abort_if($evaluation->status === 'finalized', 422, 'Evaluasi yang sudah final tidak dapat diubah.');
        $this->savePayload($request, $evaluation);

        return back()->with('success', 'Data evaluasi berhasil disimpan.');
    }

    public function review(Request $request, InkubisFormalEvaluation $evaluation)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['revision', 'finalized'])],
            'review_notes' => ['required_if:status,revision', 'nullable', 'string', 'max:5000'],
            'conclusion' => ['required_if:status,finalized', 'nullable', 'string', 'max:10000'],
        ]);
        abort_unless(in_array($evaluation->status, ['submitted', 'revision', 'draft'], true), 422, 'Status evaluasi tidak dapat diperbarui.');

        $evaluation->forceFill([
            'status' => $data['status'],
            'review_notes' => $data['review_notes'] ?? null,
            'conclusion' => $data['conclusion'] ?? $evaluation->conclusion,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'finalized_at' => $data['status'] === 'finalized' ? now() : null,
        ])->save();

        return back()->with('success', $data['status'] === 'finalized' ? 'Evaluasi telah difinalkan.' : 'Evaluasi dikembalikan untuk diperbaiki.');
    }

    private function savePayload(Request $request, InkubisFormalEvaluation $evaluation): void
    {
        $data = $request->validate([
            'answers' => ['required', 'array'],
            'main_findings' => ['nullable', 'string', 'max:10000'],
            'obstacles' => ['nullable', 'string', 'max:10000'],
            'follow_up' => ['nullable', 'string', 'max:10000'],
            'conclusion' => ['nullable', 'string', 'max:10000'],
        ]);
        $evaluation->forceFill([
            'answers' => FormalEvaluationTemplate::sanitize($evaluation->template_key, $data['answers']),
            'main_findings' => $data['main_findings'] ?? null,
            'obstacles' => $data['obstacles'] ?? null,
            'follow_up' => $data['follow_up'] ?? null,
            'conclusion' => $data['conclusion'] ?? null,
        ])->save();
    }

    private function summary(InkubisFormalEvaluation $evaluation): array
    {
        $template = FormalEvaluationTemplate::get($evaluation->template_key);

        return [
            'id' => $evaluation->id,
            'tenant' => $evaluation->tenant->nama_tenant,
            'owner' => $evaluation->tenant->user?->name,
            'program' => $evaluation->program->nama_program,
            'template_key' => $evaluation->template_key,
            'template' => $template['short_title'],
            'phase' => $evaluation->phase,
            'status' => $evaluation->status,
            'completion' => FormalEvaluationTemplate::completion($evaluation->template_key, $evaluation->answers),
            'period' => $evaluation->evaluation_start?->translatedFormat('d M Y').($evaluation->evaluation_end ? ' – '.$evaluation->evaluation_end->translatedFormat('d M Y') : ''),
        ];
    }
}
