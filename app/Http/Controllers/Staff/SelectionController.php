<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisRegistrationAssessment;
use App\Support\RegistrationSelectionSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SelectionController extends Controller
{
    public function index(Request $request, InkubisProgram $program)
    {
        $this->ensureAssignedProgram($request, $program);
        $registrations = $request->user()->assignedRegistrations()
            ->where('form_pendaftarans.inkubis_program_id', $program->id)
            ->with([
                'user:id,name,email',
                'inkubis.selectionCriteria',
                'assessors:id,name,email',
                'assessments.assessor:id,name,email',
                'assessments.scores.criterion:id,inkubis_program_id,name,weight,active',
            ])->latest('form_pendaftarans.created_at')->get();

        return inertia('Staff/Selection', [
            'program' => ['id' => $program->id, 'name' => $program->nama_program],
            'registrations' => $registrations->map(function ($registration) use ($request) {
                $selection = RegistrationSelectionSummary::calculate($registration);
                $ownAssessor = collect($selection['assessors'])->firstWhere('id', $request->user()->id);

                return [
                    'id' => $registration->id,
                    'business_name' => $registration->nama_tenant,
                    'business_type' => $registration->jenis_produk,
                    'owner' => $registration->user?->name,
                    'status' => $registration->status,
                    'own_submitted' => (bool) ($ownAssessor['submitted'] ?? false),
                    'selection' => $selection,
                ];
            })->values(),
        ]);
    }

    public function edit(Request $request, InkubisProgram $program, FormPendaftaran $registration)
    {
        $this->ensureCanAssess($request, $program, $registration);
        $program->load(['selectionCriteria' => fn ($query) => $query->where('active', true)]);
        $assessment = InkubisRegistrationAssessment::with('scores')
            ->where('form_pendaftaran_id', $registration->id)
            ->where('assessor_id', $request->user()->id)->first();
        $scoreMap = $assessment?->scores->keyBy('criterion_id') ?? collect();

        return inertia('Staff/Assessment', [
            'program' => ['id' => $program->id, 'name' => $program->nama_program],
            'registration' => [
                'id' => $registration->id,
                'business_name' => $registration->nama_tenant,
                'business_type' => $registration->jenis_produk,
                'description' => $registration->deskripsi,
                'owner' => $registration->user?->name,
                'owner_email' => $registration->user?->email,
                'status' => $registration->status,
            ],
            'criteria' => $program->selectionCriteria->map(fn ($criterion) => [
                'id' => $criterion->id,
                'name' => $criterion->name,
                'description' => $criterion->description,
                'weight' => (float) $criterion->weight,
                'score' => $scoreMap->get($criterion->id)?->score,
                'notes' => $scoreMap->get($criterion->id)?->notes,
            ])->values(),
            'assessment' => [
                'notes' => $assessment?->notes,
                'submitted_at' => $assessment?->submitted_at?->format('d M Y, H:i'),
            ],
        ]);
    }

    public function submit(Request $request, InkubisProgram $program, FormPendaftaran $registration)
    {
        $this->ensureCanAssess($request, $program, $registration);
        if ($registration->status !== 'pending') {
            throw ValidationException::withMessages(['assessment' => 'Pendaftaran ini sudah diputuskan sehingga penilaian dikunci.']);
        }

        $criteria = $program->selectionCriteria()->where('active', true)->get();
        if ($criteria->isEmpty() || abs((float) $criteria->sum('weight') - 100) >= 0.01) {
            throw ValidationException::withMessages(['assessment' => 'Rubrik belum siap. Total bobot indikator aktif harus tepat 100%.']);
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
            'scores' => ['required', 'array', 'size:'.$criteria->count()],
            'scores.*.criterion_id' => [
                'required',
                'integer',
                'distinct',
                Rule::in($criteria->pluck('id')->all()),
            ],
            'scores.*.score' => ['required', 'numeric', 'min:0', 'max:100'],
            'scores.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($registration, $request, $data) {
            $assessment = InkubisRegistrationAssessment::updateOrCreate(
                ['form_pendaftaran_id' => $registration->id, 'assessor_id' => $request->user()->id],
                ['notes' => $data['notes'] ?? null, 'submitted_at' => now()]
            );
            foreach ($data['scores'] as $row) {
                $assessment->scores()->updateOrCreate(
                    ['criterion_id' => $row['criterion_id']],
                    ['score' => $row['score'], 'notes' => $row['notes'] ?? null]
                );
            }
        });

        return redirect()->route('staff.selection.index', $program)->with('success', 'Penilaian berhasil dikirim dan masuk ke perhitungan nilai akhir.');
    }

    private function ensureAssignedProgram(Request $request, InkubisProgram $program): void
    {
        abort_unless($request->user()->staffPrograms()->whereKey($program->id)->exists(), 403);
    }

    private function ensureCanAssess(Request $request, InkubisProgram $program, FormPendaftaran $registration): void
    {
        $this->ensureAssignedProgram($request, $program);
        abort_unless($registration->inkubis_program_id === $program->id, 404);
        abort_unless($registration->assessors()->whereKey($request->user()->id)->exists(), 403);
        $registration->loadMissing('user:id,name,email');
    }
}
