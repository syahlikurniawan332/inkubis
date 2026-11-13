<?php

namespace App\Http\Controllers;

use App\Models\InkubisProgressEvidence;
use App\Models\InkubisProgressReport;
use App\Support\DriveDirectory;
use App\Support\ProgressReportSummary;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TenantProgressReportController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $request->user()->tenant()->with('inkubis')->firstOrFail();
        $indicators = $tenant->inkubis->progressIndicators()->where('active', true)->get();
        $reports = $tenant->progressReports()->with(['values', 'evidences', 'validator:id,name'])->latest('period_start')->get();

        return inertia('Tenant/Progress', [
            'tenant' => ['id' => $tenant->id, 'name' => $tenant->nama_tenant, 'program' => $tenant->inkubis->nama_program],
            'indicators' => $indicators->map(fn ($indicator) => [
                'id' => $indicator->id,
                'name' => $indicator->name,
                'description' => $indicator->description,
                'category' => $indicator->category,
                'input_type' => $indicator->input_type,
                'unit' => $indicator->unit,
                'direction' => $indicator->direction,
                'weight' => (float) $indicator->weight,
            ])->values(),
            'reports' => $reports->map(fn ($report) => ProgressReportSummary::serialize($report))->values(),
            'currentPeriod' => [
                'type' => 'monthly',
                'start' => now()->startOfMonth()->toDateString(),
                'end' => now()->endOfMonth()->toDateString(),
                'label' => now()->translatedFormat('F Y'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $tenant = $request->user()->tenant()->with('inkubis')->firstOrFail();
        $data = $request->validate([
            'period_type' => ['required', Rule::in(['weekly', 'monthly'])],
            'period_start' => ['required', 'date', 'before_or_equal:today'],
            'achievement_summary' => ['nullable', 'string', 'max:5000'],
            'obstacles' => ['nullable', 'string', 'max:5000'],
            'next_plan' => ['nullable', 'string', 'max:5000'],
            'values' => ['required', 'array', 'min:1', 'max:50'],
            'values.*.indicator_id' => ['required', 'integer', 'distinct'],
            'values.*.target' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'values.*.actual' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'values.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $start = Carbon::parse($data['period_start']);
        $start = $data['period_type'] === 'monthly' ? $start->startOfMonth() : $start->startOfWeek();
        $end = $data['period_type'] === 'monthly' ? $start->copy()->endOfMonth() : $start->copy()->endOfWeek();
        $existing = $tenant->progressReports()->where('period_type', $data['period_type'])->whereDate('period_start', $start)->first();
        if ($existing && ! in_array($existing->status, ['draft', 'revision'])) {
            throw ValidationException::withMessages(['report' => 'Laporan yang sudah diajukan atau divalidasi tidak dapat diubah.']);
        }

        $indicators = $tenant->inkubis->progressIndicators()->where('active', true)->get()->keyBy('id');
        $submittedIds = collect($data['values'])->pluck('indicator_id');
        if ($indicators->keys()->diff($submittedIds)->isNotEmpty() || $submittedIds->diff($indicators->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['values' => 'Daftar indikator berubah. Muat ulang halaman sebelum menyimpan.']);
        }

        DB::transaction(function () use ($tenant, $data, $start, $end, $indicators, $existing) {
            $report = $existing ?: new InkubisProgressReport;
            $report->forceFill([
                'inkubis_program_id' => $tenant->inkubis_program_id,
                'inkubis_tenant_id' => $tenant->id,
                'period_type' => $data['period_type'],
                'period_start' => $start,
                'period_end' => $end,
                'status' => $existing?->status === 'revision' ? 'revision' : 'draft',
                'achievement_summary' => $data['achievement_summary'] ?? null,
                'obstacles' => $data['obstacles'] ?? null,
                'next_plan' => $data['next_plan'] ?? null,
            ])->save();

            foreach ($data['values'] as $row) {
                $indicator = $indicators->get($row['indicator_id']);
                $report->values()->updateOrCreate(
                    ['inkubis_progress_indicator_id' => $indicator->id],
                    [
                        'indicator_name' => $indicator->name,
                        'category' => $indicator->category,
                        'input_type' => $indicator->input_type,
                        'unit' => $indicator->unit,
                        'direction' => $indicator->direction,
                        'weight' => $indicator->weight,
                        'target_value' => $row['target'] ?? null,
                        'actual_value' => $row['actual'] ?? null,
                        'notes' => $row['notes'] ?? null,
                    ]
                );
            }
        });

        return back()->with('success', 'Draf laporan perkembangan berhasil disimpan.');
    }

    public function submit(Request $request, InkubisProgressReport $report)
    {
        $this->authorizeTenant($request, $report);
        if (! in_array($report->status, ['draft', 'revision'])) {
            throw ValidationException::withMessages(['report' => 'Laporan ini sudah diajukan.']);
        }
        $report->load('values');
        if ($report->values->isEmpty() || $report->values->contains(fn ($value) => $value->target_value === null || $value->actual_value === null)) {
            throw ValidationException::withMessages(['report' => 'Lengkapi target dan realisasi seluruh indikator sebelum mengajukan laporan.']);
        }
        if (blank($report->achievement_summary) || blank($report->next_plan)) {
            throw ValidationException::withMessages(['report' => 'Ringkasan pencapaian dan rencana periode berikutnya wajib diisi.']);
        }

        $report->forceFill(['status' => 'submitted', 'submitted_at' => now(), 'validated_by' => null, 'validated_at' => null])->save();

        return back()->with('success', 'Laporan dikirim kepada staf untuk divalidasi.');
    }

    public function uploadEvidence(Request $request, InkubisProgressReport $report)
    {
        $this->authorizeTenant($request, $report);
        abort_unless(in_array($report->status, ['draft', 'revision']), 422, 'Bukti laporan yang sudah diajukan tidak dapat diubah.');
        $data = $request->validate(['file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp|max:10240']);
        $report->load(['tenant', 'program']);
        $file = $data['file'];
        $directory = DriveDirectory::tenantReport($report->program, $report->tenant, $report->period_start);
        $path = $directory.'/'.$file->hashName();

        try {
            $disk = Storage::disk('google');
            if (! $disk->directoryExists($directory)) {
                $disk->makeDirectory($directory);
            }
            if (! $disk->put($path, file_get_contents($file->getRealPath()))) {
                throw new \RuntimeException('Unggah bukti gagal.');
            }
            $report->evidences()->create([
                'uploaded_by' => $request->user()->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        } catch (Throwable $e) {
            report($e);
            try {
                Storage::disk('google')->delete($path);
            } catch (Throwable $cleanup) {
                report($cleanup);
            }
            throw ValidationException::withMessages(['file' => 'Bukti belum tersimpan. Periksa koneksi Google Drive lalu coba lagi.']);
        }

        return back()->with('success', 'Bukti laporan berhasil disimpan di folder laporan tenant.');
    }

    public function evidenceFile(Request $request, InkubisProgressEvidence $evidence)
    {
        $report = $evidence->report()->with('tenant')->firstOrFail();
        $user = $request->user();
        $allowed = in_array($user->role, ['admin', 'super_admin'])
            || ($user->role === 'tenant' && $report->tenant->user_id === $user->id)
            || ($user->role === 'staff' && $user->staffPrograms()->whereKey($report->inkubis_program_id)->exists());
        abort_unless($allowed, 403);

        try {
            $content = Storage::disk('google')->get($evidence->path);
            if ($content === null) {
                throw new \RuntimeException('Berkas tidak ditemukan.');
            }
            $preview = $request->boolean('preview') && in_array($evidence->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

            return response($content)
                ->header('Content-Type', $preview ? $evidence->mime_type : 'application/octet-stream')
                ->header('Content-Disposition', ($preview ? 'inline' : 'attachment').'; filename="'.str_replace('"', '', $evidence->original_name).'"')
                ->header('X-Content-Type-Options', 'nosniff')->header('Cache-Control', 'private, no-store');
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Bukti belum dapat dibuka.'], 503);
        }
    }

    public function deleteEvidence(Request $request, InkubisProgressEvidence $evidence)
    {
        $report = $evidence->report;
        $this->authorizeTenant($request, $report);
        abort_unless(in_array($report->status, ['draft', 'revision']), 422);
        try {
            if (! Storage::disk('google')->delete($evidence->path)) {
                throw new \RuntimeException('Penghapusan Drive gagal.');
            }
            $evidence->delete();
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['file' => 'Bukti belum berhasil dihapus.']);
        }

        return back()->with('success', 'Bukti laporan dihapus.');
    }

    private function authorizeTenant(Request $request, InkubisProgressReport $report): void
    {
        $tenant = $request->user()->tenant;
        abort_unless($tenant && $report->inkubis_tenant_id === $tenant->id, 403);
    }
}
