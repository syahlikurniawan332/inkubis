<?php

namespace App\Http\Controllers;

use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Models\PostIncubationPeriod;
use App\Models\PostIncubationReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PostIncubationReportController extends Controller
{
    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request, false);
        $currentStage = $this->stage($tenant);
        $isEligible = $currentStage === InkubisProgram::STAGE_POST_INCUBATION;

        if (! $isEligible) {
            return Inertia::render('Tenant/PostIncubation/Index', [
                'periods' => [],
                'chartSeries' => [],
                'tenantName' => $tenant->nama_tenant,
                'isEligible' => false,
                'currentStage' => $currentStage,
                'postIncubationWindow' => null,
            ]);
        }

        $postIncubationWindow = $this->postIncubationWindow($tenant);
        $periods = PostIncubationPeriod::query()
            ->where('inkubis_program_id', $tenant->inkubis_program_id)
            ->when($postIncubationWindow, fn ($query) => $query
                ->whereDate('starts_on', '>=', $postIncubationWindow['startsOn'])
                ->whereDate('ends_on', '<=', $postIncubationWindow['endsOn']))
            ->where(fn ($query) => $query->where('is_active', true)->orWhereHas('reports', fn ($reports) => $reports->where('inkubis_tenant_id', $tenant->id)))
            ->with(['reports' => fn ($query) => $query->where('inkubis_tenant_id', $tenant->id)])
            ->orderByDesc('starts_on')
            ->get();

        $verified = $tenant->postIncubationReports()
            ->where('status', 'verified')
            ->with('period')
            ->get()
            ->sortBy(fn (PostIncubationReport $report) => $report->period?->ends_on)
            ->values();

        return Inertia::render('Tenant/PostIncubation/Index', [
            'periods' => $periods->map(function (PostIncubationPeriod $period) {
                $report = $period->reports->first();

                return [
                    'id' => $period->id,
                    'name' => $period->name,
                    'startsOn' => $period->starts_on->format('Y-m-d'),
                    'endsOn' => $period->ends_on->format('Y-m-d'),
                    'dueOn' => $period->due_on->format('Y-m-d'),
                    'isActive' => $period->is_active,
                    'isOpen' => $period->is_active
                        && ! now()->startOfDay()->lt($period->starts_on)
                        && ! now()->startOfDay()->gt($period->due_on),
                    'report' => $report ? $this->serializeReport($report) : null,
                ];
            }),
            'chartSeries' => $verified->map(fn (PostIncubationReport $report) => [
                'period' => $report->period?->name,
                'endsOn' => $report->period?->ends_on?->format('Y-m-d'),
                'revenue' => (float) $report->revenue_amount,
                'production' => (float) $report->production_quantity,
                'sold' => (float) $report->sold_quantity,
                'unit' => $report->production_unit,
                'employees' => $report->employee_count,
            ]),
            'tenantName' => $tenant->nama_tenant,
            'isEligible' => true,
            'currentStage' => $currentStage,
            'postIncubationWindow' => $postIncubationWindow,
        ]);
    }

    public function save(Request $request, PostIncubationPeriod $period): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $this->assertPeriod($period, $tenant);

        $report = PostIncubationReport::query()
            ->where('post_incubation_period_id', $period->id)
            ->where('inkubis_tenant_id', $tenant->id)
            ->first() ?? new PostIncubationReport;
        if ($report->exists && ! $report->isEditable()) {
            throw ValidationException::withMessages(['report' => 'Laporan yang sudah dikirim atau diverifikasi tidak dapat diubah.']);
        }

        $data = $request->validate($this->reportRules());
        $report->forceFill([
            'post_incubation_period_id' => $period->id,
            'inkubis_tenant_id' => $tenant->id,
            'status' => $report->exists ? $report->status : 'draft',
            'revenue_amount' => $data['revenueAmount'] ?? null,
            'production_quantity' => $data['productionQuantity'] ?? null,
            'production_unit' => $data['productionUnit'] ?? null,
            'sold_quantity' => $data['soldQuantity'] ?? null,
            'employee_count' => $data['employeeCount'] ?? null,
            'achievements' => $data['achievements'] ?? null,
            'obstacles' => $data['obstacles'] ?? null,
            'assistance_needs' => $data['assistanceNeeds'] ?? null,
            'additional_notes' => $data['additionalNotes'] ?? null,
        ])->save();

        return back()->with('success', 'Draf laporan berhasil disimpan.');
    }

    public function submit(Request $request, PostIncubationPeriod $period): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $this->assertPeriod($period, $tenant);
        $report = PostIncubationReport::query()
            ->where('post_incubation_period_id', $period->id)
            ->where('inkubis_tenant_id', $tenant->id)
            ->firstOrFail();

        if (! $report->isEditable()) {
            throw ValidationException::withMessages(['report' => 'Laporan ini tidak dapat dikirim kembali.']);
        }
        if (! $report->hasCoreMetrics()) {
            throw ValidationException::withMessages(['report' => 'Lengkapi omzet, produksi, satuan produksi, jumlah terjual, dan tenaga kerja sebelum mengirim laporan.']);
        }

        $report->forceFill([
            'status' => 'submitted',
            'submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        return back()->with('success', 'Laporan berhasil dikirim untuk diperiksa.');
    }

    private function tenant(Request $request, bool $mustBePostIncubation = true): InkubisTenant
    {
        $tenant = $request->user()->tenant()->with(['stage', 'inkubis.stage'])->firstOrFail();
        if ($mustBePostIncubation) {
            abort_unless($this->stage($tenant) === InkubisProgram::STAGE_POST_INCUBATION, 403, 'Laporan hanya tersedia pada tahap Pasca-Inkubasi.');
        }

        return $tenant;
    }

    private function stage(InkubisTenant $tenant): ?string
    {
        return $tenant->stage?->tahapan_inkubasi
            ?? $tenant->inkubis?->stage?->tahapan_inkubasi;
    }

    private function assertPeriod(PostIncubationPeriod $period, InkubisTenant $tenant): void
    {
        abort_unless($period->inkubis_program_id === $tenant->inkubis_program_id, 404);
        $window = $this->postIncubationWindow($tenant);
        if ($window && ($period->starts_on->lt($window['startsOn']) || $period->ends_on->gt($window['endsOn']))) {
            throw ValidationException::withMessages(['period' => 'Periode ini berada di luar masa Pasca-Inkubasi tenant.']);
        }
        if (! $period->is_active) {
            throw ValidationException::withMessages(['period' => 'Periode laporan sedang tidak aktif.']);
        }
        if (now()->startOfDay()->lt($period->starts_on)) {
            throw ValidationException::withMessages(['period' => 'Periode laporan belum dimulai.']);
        }
        if (now()->startOfDay()->gt($period->due_on)) {
            throw ValidationException::withMessages(['period' => 'Batas pengiriman laporan sudah berakhir.']);
        }
    }

    private function postIncubationWindow(InkubisTenant $tenant): ?array
    {
        $transition = $tenant->stageTransitions()
            ->where('status', 'applied')
            ->whereHas('toStage', fn ($query) => $query->where('tahapan_inkubasi', InkubisProgram::STAGE_POST_INCUBATION))
            ->latest('effective_on')
            ->first();

        if (! $transition) {
            return null;
        }

        $startsOn = $transition->effective_on->copy()->startOfDay();

        return [
            'startsOn' => $startsOn->toDateString(),
            'endsOn' => $startsOn->copy()->addYears(2)->subDay()->toDateString(),
        ];
    }

    private function reportRules(): array
    {
        return [
            'revenueAmount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'productionQuantity' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'productionUnit' => ['nullable', 'string', 'max:60', 'required_with:productionQuantity,soldQuantity'],
            'soldQuantity' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'employeeCount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'achievements' => ['nullable', 'string', 'max:5000'],
            'obstacles' => ['nullable', 'string', 'max:5000'],
            'assistanceNeeds' => ['nullable', 'string', 'max:5000'],
            'additionalNotes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function serializeReport(PostIncubationReport $report): array
    {
        return [
            'id' => $report->id,
            'status' => $report->status,
            'revenueAmount' => $report->revenue_amount,
            'productionQuantity' => $report->production_quantity,
            'productionUnit' => $report->production_unit,
            'soldQuantity' => $report->sold_quantity,
            'employeeCount' => $report->employee_count,
            'achievements' => $report->achievements,
            'obstacles' => $report->obstacles,
            'assistanceNeeds' => $report->assistance_needs,
            'additionalNotes' => $report->additional_notes,
            'submittedAt' => $report->submitted_at?->format('d-m-Y H:i'),
            'reviewedAt' => $report->reviewed_at?->format('d-m-Y H:i'),
            'reviewNotes' => $report->review_notes,
            'canEdit' => $report->isEditable(),
        ];
    }
}
