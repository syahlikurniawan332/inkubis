<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisSelectionCriterion;
use App\Support\RegistrationSelectionSummary;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SelectionController extends Controller
{
    public function index(InkubisProgram $program)
    {
        $program->load([
            'selectionCriteria',
            'staffMembers:id,name,email',
            'registrationForms' => fn ($query) => $query->with([
                'user:id,name,email',
                'assessors:id,name,email',
                'assessments.assessor:id,name,email',
                'assessments.scores.criterion:id,inkubis_program_id,name,weight,active',
            ])->latest(),
        ]);

        return inertia('Admin/Selection', [
            'program' => [
                'id' => $program->id,
                'name' => $program->nama_program,
                'description' => $program->deskripsi,
            ],
            'criteria' => $program->selectionCriteria->map(fn ($criterion) => [
                'id' => $criterion->id,
                'name' => $criterion->name,
                'description' => $criterion->description,
                'weight' => (float) $criterion->weight,
                'sort_order' => $criterion->sort_order,
                'active' => $criterion->active,
                'locked' => $criterion->scores()->exists(),
            ])->values(),
            'staff' => $program->staffMembers->map->only(['id', 'name', 'email'])->values(),
            'registrations' => $program->registrationForms->map(fn ($registration) => [
                'id' => $registration->id,
                'business_name' => $registration->nama_tenant,
                'business_type' => $registration->jenis_produk,
                'description' => $registration->deskripsi,
                'status' => $registration->status,
                'owner' => $registration->user?->name,
                'owner_email' => $registration->user?->email,
                'created_at' => $registration->created_at?->format('d M Y'),
                'selection' => RegistrationSelectionSummary::calculate($registration),
            ])->values(),
        ]);
    }

    public function storeCriterion(Request $request, InkubisProgram $program)
    {
        $data = $this->criterionData($request);
        $program->selectionCriteria()->create($data);

        return back()->with('success', 'Indikator penilaian berhasil ditambahkan.');
    }

    public function updateCriterion(Request $request, InkubisProgram $program, InkubisSelectionCriterion $criterion)
    {
        $this->ensureCriterionBelongsToProgram($program, $criterion);
        if ($criterion->scores()->exists()) {
            throw ValidationException::withMessages(['criterion' => 'Indikator yang sudah dipakai menilai tidak dapat diubah.']);
        }

        $criterion->update($this->criterionData($request));

        return back()->with('success', 'Indikator penilaian berhasil diperbarui.');
    }

    public function destroyCriterion(InkubisProgram $program, InkubisSelectionCriterion $criterion)
    {
        $this->ensureCriterionBelongsToProgram($program, $criterion);
        if ($criterion->scores()->exists()) {
            throw ValidationException::withMessages(['criterion' => 'Indikator yang sudah dipakai menilai tidak dapat dihapus.']);
        }

        $criterion->delete();

        return back()->with('success', 'Indikator penilaian dihapus.');
    }

    public function assignAssessors(Request $request, InkubisProgram $program, FormPendaftaran $registration)
    {
        abort_unless($registration->inkubis_program_id === $program->id, 404);
        if ($registration->status !== 'pending') {
            throw ValidationException::withMessages(['assessor_ids' => 'Penilai tidak dapat diubah setelah pendaftaran diputuskan.']);
        }

        $data = $request->validate([
            'assessor_ids' => ['array'],
            'assessor_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('inkubis_program_staff', 'user_id')->where('inkubis_program_id', $program->id),
            ],
        ]);
        $ids = collect($data['assessor_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $submittedIds = $registration->assessments()->whereNotNull('submitted_at')->pluck('assessor_id');
        if ($submittedIds->diff($ids)->isNotEmpty()) {
            throw ValidationException::withMessages(['assessor_ids' => 'Penilai yang sudah mengirim penilaian tidak dapat dilepas.']);
        }

        $sync = $ids->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $request->user()->id]])->all();
        $registration->assessors()->sync($sync);

        return back()->with('success', 'Penugasan penilai berhasil diperbarui.');
    }

    private function criterionData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'weight' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'active' => ['required', 'boolean'],
        ]);
    }

    private function ensureCriterionBelongsToProgram(InkubisProgram $program, InkubisSelectionCriterion $criterion): void
    {
        abort_unless($criterion->inkubis_program_id === $program->id, 404);
    }
}
