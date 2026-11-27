<?php

namespace App\Http\Controllers;

use App\Models\InkubisFormalEvaluation;
use App\Support\FormalEvaluationPresenter;
use App\Support\FormalEvaluationTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FormalEvaluationController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $request->user()->tenant()->with('inkubis:id,nama_program')->firstOrFail();
        $evaluations = $tenant->formalEvaluations()->with(['program:id,nama_program', 'tenant:id,user_id,nama_tenant', 'tenant.user:id,name,email', 'reviewer:id,name', 'evidences'])->latest('evaluation_start')->latest()->get();

        return inertia('Tenant/Evaluations/Index', [
            'tenant' => ['id' => $tenant->id, 'name' => $tenant->nama_tenant, 'program' => $tenant->inkubis->nama_program],
            'evaluations' => $evaluations->map(fn ($evaluation) => FormalEvaluationPresenter::make($evaluation))->values(),
        ]);
    }

    public function show(Request $request, InkubisFormalEvaluation $evaluation)
    {
        $this->authorizeTenant($request, $evaluation);

        return inertia('Tenant/Evaluations/Show', [
            'evaluation' => FormalEvaluationPresenter::make($evaluation),
        ]);
    }

    public function update(Request $request, InkubisFormalEvaluation $evaluation)
    {
        $this->authorizeTenant($request, $evaluation);
        abort_unless(in_array($evaluation->status, ['draft', 'revision'], true), 422, 'Evaluasi yang sudah diajukan tidak dapat diubah.');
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

        return back()->with('success', 'Draf evaluasi berhasil disimpan.');
    }

    public function submit(Request $request, InkubisFormalEvaluation $evaluation)
    {
        $this->authorizeTenant($request, $evaluation);
        abort_unless(in_array($evaluation->status, ['draft', 'revision'], true), 422, 'Evaluasi ini sudah diajukan.');

        if (FormalEvaluationTemplate::completion($evaluation->template_key, $evaluation->answers) === 0) {
            throw ValidationException::withMessages(['evaluation' => 'Isi data evaluasi terlebih dahulu sebelum mengajukan.']);
        }
        if (blank($evaluation->main_findings) || blank($evaluation->follow_up)) {
            throw ValidationException::withMessages(['evaluation' => 'Temuan utama dan tindak lanjut wajib diisi sebelum mengajukan.']);
        }

        $evaluation->forceFill([
            'status' => 'submitted',
            'submitted_at' => now(),
            'review_notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        return back()->with('success', 'Evaluasi dikirim kepada Super Admin untuk diperiksa.');
    }

    private function authorizeTenant(Request $request, InkubisFormalEvaluation $evaluation): void
    {
        $tenant = $request->user()->tenant;
        abort_unless($tenant && $evaluation->inkubis_tenant_id === $tenant->id, 403);
    }
}
