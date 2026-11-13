<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\InkubisMentoringNote;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MentoringNoteController extends Controller
{
    private function authorizeScope(Request $request, InkubisProgram $program, InkubisTenant $tenant): void
    {
        abort_unless($request->user()->staffPrograms()->whereKey($program->id)->exists(), 403);
        abort_unless($tenant->inkubis_program_id === $program->id, 404);
    }

    private function rules(): array
    {
        return [
            'activity_date' => ['required', 'date', 'before_or_equal:today'],
            'topic' => ['required', 'string', 'max:255'],
            'notes' => ['required', 'string', 'max:5000'],
            'follow_up_date' => ['nullable', 'date', 'after_or_equal:activity_date'],
            'status' => ['required', Rule::in(['planned', 'completed'])],
        ];
    }

    public function store(Request $request, InkubisProgram $program, InkubisTenant $tenant)
    {
        $this->authorizeScope($request, $program, $tenant);
        $data = $request->validate($this->rules());

        InkubisMentoringNote::create([
            ...$data,
            'inkubis_program_id' => $program->id,
            'inkubis_tenant_id' => $tenant->id,
            'staff_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Catatan pendampingan berhasil disimpan.');
    }

    public function update(Request $request, InkubisProgram $program, InkubisTenant $tenant, InkubisMentoringNote $note)
    {
        $this->authorizeScope($request, $program, $tenant);
        abort_unless($note->inkubis_program_id === $program->id && $note->inkubis_tenant_id === $tenant->id, 404);
        abort_unless($note->staff_id === $request->user()->id, 403);
        $data = $request->validate($this->rules());

        DB::transaction(fn () => InkubisMentoringNote::lockForUpdate()->findOrFail($note->id)->update($data));

        return back()->with('success', 'Catatan pendampingan berhasil diperbarui.');
    }

    public function destroy(Request $request, InkubisProgram $program, InkubisTenant $tenant, InkubisMentoringNote $note)
    {
        $this->authorizeScope($request, $program, $tenant);
        abort_unless($note->inkubis_program_id === $program->id && $note->inkubis_tenant_id === $tenant->id, 404);
        abort_unless($note->staff_id === $request->user()->id, 403);
        $note->delete();

        return back()->with('success', 'Catatan pendampingan berhasil dihapus.');
    }
}
