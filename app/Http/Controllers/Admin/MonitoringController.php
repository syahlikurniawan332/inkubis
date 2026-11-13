<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InkubisProgram;
use App\Models\InkubisProgressIndicator;
use App\Models\InkubisProgressValue;
use App\Support\ProgressReportSummary;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $programs = InkubisProgram::orderByDesc('tanggal_penyelenggaraan')->get(['id', 'nama_program']);
        $program = InkubisProgram::find($request->integer('program')) ?? InkubisProgram::orderByDesc('tanggal_penyelenggaraan')->first();
        if (! $program) {
            return inertia('Admin/Monitoring', ['programs' => [], 'program' => null, 'indicators' => [], 'tenants' => [], 'trend' => [], 'totals' => []]);
        }

        $program->load([
            'progressIndicators',
            'tenants' => fn ($query) => $query->with(['progressReports' => fn ($reports) => $reports->with('values')->latest('period_start')]),
        ]);
        $allReports = $program->tenants->flatMap->progressReports;
        $trend = $allReports->where('status', 'validated')->groupBy(fn ($report) => $report->period_start->format('Y-m'))
            ->sortKeys()->map(fn ($reports, $month) => [
                'month' => $month,
                'label' => $reports->first()->period_start->translatedFormat('M Y'),
                'score' => round((float) $reports->map(fn ($report) => ProgressReportSummary::score($report))->filter(fn ($score) => $score !== null)->avg(), 2),
            ])->values();

        return inertia('Admin/Monitoring', [
            'programs' => $programs,
            'program' => ['id' => $program->id, 'name' => $program->nama_program],
            'indicators' => $program->progressIndicators->map(fn ($indicator) => [
                'id' => $indicator->id, 'name' => $indicator->name, 'description' => $indicator->description,
                'category' => $indicator->category, 'input_type' => $indicator->input_type, 'unit' => $indicator->unit,
                'direction' => $indicator->direction, 'weight' => (float) $indicator->weight,
                'sort_order' => $indicator->sort_order, 'active' => $indicator->active,
            ])->values(),
            'tenants' => $program->tenants->map(function ($tenant) {
                $latest = $tenant->progressReports->first();
                $previous = $tenant->progressReports->skip(1)->first();
                $latestScore = $latest ? ProgressReportSummary::score($latest) : null;
                $previousScore = $previous ? ProgressReportSummary::score($previous) : null;

                return [
                    'id' => $tenant->id,
                    'name' => $tenant->nama_tenant,
                    'latest_score' => $latestScore,
                    'change' => $latestScore !== null && $previousScore !== null ? round($latestScore - $previousScore, 2) : null,
                    'latest_period' => $latest?->period_start?->translatedFormat('M Y'),
                    'latest_status' => $latest?->status ?? 'missing',
                    'report_count' => $tenant->progressReports->count(),
                ];
            })->values(),
            'trend' => $trend,
            'totals' => [
                'tenants' => $program->tenants->count(),
                'reports' => $allReports->count(),
                'waiting' => $allReports->where('status', 'submitted')->count(),
                'validated' => $allReports->where('status', 'validated')->count(),
                'average' => round((float) $allReports->where('status', 'validated')->map(fn ($report) => ProgressReportSummary::score($report))->filter(fn ($score) => $score !== null)->avg(), 2),
            ],
        ]);
    }

    public function storeIndicator(Request $request, InkubisProgram $program)
    {
        $data = $this->indicatorData($request, $program);
        $data['sort_order'] ??= ($program->progressIndicators()->max('sort_order') ?? 0) + 1;
        $program->progressIndicators()->create($data);

        return back()->with('success', 'Indikator perkembangan berhasil ditambahkan.');
    }

    public function updateIndicator(Request $request, InkubisProgram $program, InkubisProgressIndicator $indicator)
    {
        abort_unless($indicator->inkubis_program_id === $program->id, 404);
        $indicator->update($this->indicatorData($request, $program, $indicator));

        return back()->with('success', 'Indikator perkembangan berhasil diperbarui. Laporan lama tetap memakai snapshot sebelumnya.');
    }

    public function destroyIndicator(InkubisProgram $program, InkubisProgressIndicator $indicator)
    {
        abort_unless($indicator->inkubis_program_id === $program->id, 404);
        if ($indicator->active && $program->progressIndicators()->where('active', true)->count() <= 1) {
            throw ValidationException::withMessages(['indicator' => 'Program harus memiliki minimal satu indikator aktif.']);
        }
        if (InkubisProgressValue::where('inkubis_progress_indicator_id', $indicator->id)->exists()) {
            $indicator->update(['active' => false]);
        } else {
            $indicator->delete();
        }

        return back()->with('success', 'Indikator dinonaktifkan. Snapshot pada laporan lama tetap tersimpan.');
    }

    private function indicatorData(Request $request, InkubisProgram $program, ?InkubisProgressIndicator $indicator = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('inkubis_progress_indicators')->where('inkubis_program_id', $program->id)->ignore($indicator?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:80'],
            'input_type' => ['required', Rule::in(['number', 'currency', 'percentage', 'boolean'])],
            'unit' => ['nullable', 'string', 'max:40'],
            'direction' => ['required', Rule::in(['increase', 'decrease', 'completion'])],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'active' => ['required', 'boolean'],
        ]);
    }
}
