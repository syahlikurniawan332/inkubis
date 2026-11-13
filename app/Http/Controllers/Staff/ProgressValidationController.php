<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\InkubisProgressReport;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProgressValidationController extends Controller
{
    public function update(Request $request, InkubisProgram $program, InkubisTenant $tenant, InkubisProgressReport $report)
    {
        abort_unless($request->user()->staffPrograms()->whereKey($program->id)->exists(), 403);
        abort_unless($tenant->inkubis_program_id === $program->id && $report->inkubis_tenant_id === $tenant->id, 404);
        if ($report->status !== 'submitted') {
            throw ValidationException::withMessages(['report' => 'Hanya laporan yang sedang menunggu validasi yang dapat diproses.']);
        }
        $data = $request->validate([
            'status' => ['required', Rule::in(['validated', 'revision'])],
            'notes' => ['required_if:status,revision', 'nullable', 'string', 'max:3000'],
        ]);

        $report->forceFill([
            'status' => $data['status'],
            'validation_notes' => $data['notes'] ?? null,
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
        ])->save();

        return back()->with('success', $data['status'] === 'validated' ? 'Laporan perkembangan sudah divalidasi.' : 'Laporan dikembalikan kepada tenant untuk diperbaiki.');
    }
}
