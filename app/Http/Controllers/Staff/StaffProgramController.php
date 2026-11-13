<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DocumentController;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Support\TenantProfileCompleteness;
use App\Support\ProgressReportSummary;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffProgramController extends Controller
{
    private function data(Request $request, InkubisProgram $program, ?InkubisTenant $tenant = null, ?InkubisStage $stage = null): array
    {
        abort_unless($request->user()->staffPrograms()->whereKey($program->id)->exists(), 403);

        $tenants = $program->tenants()->with('user:id,name,email')->get()->map(function ($item) {
            $item->setAttribute('profile_completeness', TenantProfileCompleteness::calculate($item));

            return $item;
        });

        return [
            'program' => $program->load('stage'),
            'tenants' => $tenants,
            'stages' => InkubisStage::all(),
            'tenant' => $tenant?->load('user:id,name,email'),
            'profileCompleteness' => $tenant ? TenantProfileCompleteness::calculate($tenant) : null,
            'profileOptions' => TenantProfileCompleteness::options(),
            'stage' => $stage,
            'documents' => DocumentController::listing($request, $program->id, $tenant?->id, $stage?->id),
            'mentoringNotes' => $tenant ? $tenant->mentoringNotes()->with('staff:id,name')->latest('activity_date')->latest()->get() : [],
            'progressReports' => $tenant ? $tenant->progressReports()->with(['values', 'evidences', 'validator:id,name'])->latest('period_start')->get()
                ->map(fn ($report) => ProgressReportSummary::serialize($report))->values() : [],
        ];
    }

    public function index(Request $request, $id)
    {
        return inertia('Staff/Program', $this->data($request, InkubisProgram::findOrFail($id)));
    }

    public function tenant(Request $request, InkubisProgram $program, InkubisTenant $tenant)
    {
        abort_unless($tenant->inkubis_program_id === $program->id, 404);

        return inertia('Staff/DetailTenant', $this->data($request, $program, $tenant));
    }

    public function stage(Request $request, InkubisProgram $program, InkubisStage $stage)
    {
        return inertia('Staff/DetailPhase', $this->data($request, $program, null, $stage));
    }

    public function updateTenant(Request $request, InkubisProgram $program, InkubisTenant $tenant)
    {
        abort_unless($request->user()->staffPrograms()->whereKey($program->id)->exists(), 403);
        abort_unless($tenant->inkubis_program_id === $program->id, 404);
        $data = $request->validate([
            'nama_tenant' => 'required|string|max:255',
            'jenis_produk' => ['required', Rule::in(InkubisTenant::BUSINESS_CLUSTERS)],
        ]);
        $tenant->nama_tenant = $data['nama_tenant'];
        $tenant->jenis_produk = $data['jenis_produk'];
        $tenant->save();

        return back()->with('success', 'Identitas usaha berhasil diperbarui.');
    }
}
