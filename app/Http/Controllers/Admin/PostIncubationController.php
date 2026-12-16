<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Models\PostIncubationPeriod;
use App\Models\PostIncubationReport;
use App\Support\TenantStageTransitionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PostIncubationController extends Controller
{
    public function index(): Response
    {
        TenantStageTransitionManager::applyDue();

        $periods = PostIncubationPeriod::query()
            ->with('program:id,nama_program')
            ->withCount('reports')
            ->orderByDesc('starts_on')
            ->get()
            ->map(fn (PostIncubationPeriod $period) => [
                'id' => $period->id,
                'programId' => $period->inkubis_program_id,
                'programName' => $period->program?->nama_program,
                'name' => $period->name,
                'startsOn' => $period->starts_on->format('Y-m-d'),
                'endsOn' => $period->ends_on->format('Y-m-d'),
                'dueOn' => $period->due_on->format('Y-m-d'),
                'isActive' => $period->is_active,
                'reportCount' => $period->reports_count,
                'durationDays' => $period->starts_on->diffInDays($period->ends_on) + 1,
            ]);

        $reports = PostIncubationReport::query()
            ->with([
                'period.program:id,nama_program',
                'tenant:id,user_id,nama_tenant,jenis_produk',
                'tenant.user:id,name,email',
                'reviewer:id,name',
            ])
            ->latest('submitted_at')
            ->latest()
            ->get();

        $programs = InkubisProgram::query()
            ->withCount(['tenants as postTenantCount' => fn ($query) => $query->whereHas(
                'stage',
                fn ($stage) => $stage->where('tahapan_inkubasi', InkubisProgram::STAGE_POST_INCUBATION)
            )])
            ->orderBy('nama_program')
            ->get(['id', 'nama_program'])
            ->map(fn (InkubisProgram $program) => [
                'id' => $program->id,
                'name' => $program->nama_program,
                'postTenantCount' => $program->postTenantCount,
            ]);

        $transitionTenants = InkubisTenant::query()
            ->whereHas('stage', fn ($stage) => $stage->whereIn('tahapan_inkubasi', [
                InkubisProgram::STAGE_INCUBATION,
                InkubisProgram::STAGE_POST_INCUBATION,
            ]))
            ->with([
                'stage:id,tahapan_inkubasi',
                'inkubis:id,nama_program',
                'user:id,name,email',
                'stageTransitions' => fn ($query) => $query
                    ->with(['fromStage:id,tahapan_inkubasi', 'toStage:id,tahapan_inkubasi', 'decidedBy:id,name'])
                    ->latest('id'),
            ])
            ->orderBy('nama_tenant')
            ->get()
            ->map(function (InkubisTenant $tenant) {
                $pending = $tenant->stageTransitions->firstWhere('status', 'scheduled');
                $latestApplied = $tenant->stageTransitions->firstWhere('status', 'applied');
                $postIncubationStartsOn = $latestApplied?->effective_on?->copy();

                return [
                    'id' => $tenant->id,
                    'name' => $tenant->nama_tenant,
                    'ownerName' => $tenant->user?->name,
                    'ownerEmail' => $tenant->user?->email,
                    'programName' => $tenant->inkubis?->nama_program,
                    'currentStage' => $tenant->stage?->tahapan_inkubasi,
                    'scheduledTransition' => $pending ? [
                        'id' => $pending->id,
                        'effectiveOn' => $pending->effective_on->format('Y-m-d'),
                        'notes' => $pending->notes,
                        'decidedBy' => $pending->decidedBy?->name,
                        'decidedAt' => $pending->decided_at?->format('d-m-Y H:i'),
                    ] : null,
                    'lastAppliedTransition' => $latestApplied ? [
                        'effectiveOn' => $latestApplied->effective_on->format('Y-m-d'),
                        'appliedAt' => $latestApplied->applied_at?->format('d-m-Y H:i'),
                        'decidedBy' => $latestApplied->decidedBy?->name,
                        'notes' => $latestApplied->notes,
                    ] : null,
                    'postIncubationWindow' => $postIncubationStartsOn ? [
                        'startsOn' => $postIncubationStartsOn->toDateString(),
                        'endsOn' => $postIncubationStartsOn->copy()->addYears(2)->subDay()->toDateString(),
                    ] : null,
                    'history' => $tenant->stageTransitions->take(5)->map(fn ($transition) => [
                        'id' => $transition->id,
                        'fromStage' => $transition->fromStage?->tahapan_inkubasi,
                        'toStage' => $transition->toStage?->tahapan_inkubasi,
                        'effectiveOn' => $transition->effective_on->format('Y-m-d'),
                        'status' => $transition->status,
                        'decidedBy' => $transition->decidedBy?->name,
                        'notes' => $transition->notes,
                    ])->values(),
                ];
            });

        return Inertia::render('Admin/PostIncubation/Index', [
            'periods' => $periods,
            'programs' => $programs,
            'reports' => $reports->map(fn (PostIncubationReport $report) => $this->serializeReport($report)),
            'totals' => [
                'all' => $reports->count(),
                'submitted' => $reports->where('status', 'submitted')->count(),
                'revisionRequired' => $reports->where('status', 'revision_required')->count(),
                'verified' => $reports->where('status', 'verified')->count(),
            ],
            'chartSeries' => $reports
                ->where('status', 'verified')
                ->sortBy(fn (PostIncubationReport $report) => $report->period?->ends_on)
                ->groupBy('inkubis_tenant_id')
                ->map(fn ($items) => [
                    'tenantId' => $items->first()->inkubis_tenant_id,
                    'tenantName' => $items->first()->tenant?->nama_tenant,
                    'programName' => $items->first()->period?->program?->nama_program,
                    'values' => $items->map(fn (PostIncubationReport $report) => $this->chartValue($report))->values(),
                ])->values(),
            'transitionTenants' => $transitionTenants,
            'transitionTotals' => [
                'incubation' => $transitionTenants->where('currentStage', InkubisProgram::STAGE_INCUBATION)->count(),
                'scheduled' => $transitionTenants->whereNotNull('scheduledTransition')->count(),
                'postIncubation' => $transitionTenants->where('currentStage', InkubisProgram::STAGE_POST_INCUBATION)->count(),
            ],
        ]);
    }

    public function scheduleTransition(Request $request, InkubisTenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'effectiveOn' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $transition = TenantStageTransitionManager::schedule(
            $tenant,
            $data['effectiveOn'],
            $request->user()->id,
            $data['notes'] ?? null,
        );

        return back()->with(
            'success',
            $transition->status === 'applied'
                ? 'Tenant berhasil dipindahkan ke Pasca-Inkubasi.'
                : 'Perpindahan tenant ke Pasca-Inkubasi berhasil dijadwalkan.'
        );
    }

    public function cancelTransition(Request $request, InkubisTenant $tenant): RedirectResponse
    {
        TenantStageTransitionManager::cancel($tenant, $request->user()->id);

        return back()->with('success', 'Jadwal perpindahan tenant berhasil dibatalkan.');
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        if ($request->filled('frequency')) {
            return $this->storePeriodSchedule($request);
        }

        $data = $this->validatedPeriodData($request);

        $period = new PostIncubationPeriod;
        $period->forceFill([
            'inkubis_program_id' => $data['programId'],
            'name' => $data['name'],
            'starts_on' => $data['startsOn'],
            'ends_on' => $data['endsOn'],
            'due_on' => $data['dueOn'],
            'is_active' => true,
            'created_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Periode laporan Pasca-Inkubasi berhasil dibuat.');
    }

    private function storePeriodSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'programId' => ['required', 'exists:inkubis_programs,id'],
            'frequency' => ['required', Rule::in(['monthly', 'quarterly', 'semester', 'annual', 'custom'])],
            'customIntervalMonths' => ['nullable', 'integer', 'min:1', 'max:24', Rule::requiredIf($request->input('frequency') === 'custom')],
            'startsOn' => ['required', 'date'],
            'endsOn' => ['required', 'date', 'after_or_equal:startsOn'],
            'submissionGraceDays' => ['required', 'integer', 'min:0', 'max:90'],
        ], [], [
            'programId' => 'program',
            'frequency' => 'pola laporan',
            'customIntervalMonths' => 'jarak laporan khusus',
            'startsOn' => 'tanggal mulai',
            'endsOn' => 'tanggal selesai',
            'submissionGraceDays' => 'waktu pengiriman',
        ]);

        $startsOn = Carbon::parse($data['startsOn'])->startOfDay();
        $endsOn = Carbon::parse($data['endsOn'])->startOfDay();
        if ($endsOn->gt($startsOn->copy()->addYears(2)->subDay())) {
            throw ValidationException::withMessages([
                'endsOn' => 'Rentang jadwal maksimal dua tahun sejak tanggal mulai Pasca-Inkubasi.',
            ]);
        }

        $overlaps = PostIncubationPeriod::query()
            ->where('inkubis_program_id', $data['programId'])
            ->whereDate('starts_on', '<=', $data['endsOn'])
            ->whereDate('ends_on', '>=', $data['startsOn'])
            ->exists();
        if ($overlaps) {
            throw ValidationException::withMessages([
                'startsOn' => 'Sebagian rentang jadwal bertumpang tindih dengan periode yang sudah ada pada program ini.',
            ]);
        }

        $intervalMonths = match ($data['frequency']) {
            'monthly' => 1,
            'quarterly' => 3,
            'semester' => 6,
            'annual' => 12,
            default => (int) $data['customIntervalMonths'],
        };
        $frequencyLabel = match ($data['frequency']) {
            'monthly' => 'Bulanan',
            'quarterly' => 'Triwulan',
            'semester' => 'Semester',
            'annual' => 'Tahunan',
            default => "Setiap {$intervalMonths} Bulan",
        };

        $schedule = [];
        $cursor = $startsOn->copy();
        $sequence = 1;
        while ($cursor->lte($endsOn)) {
            $periodEnd = $cursor->copy()->addMonthsNoOverflow($intervalMonths)->subDay();
            if ($periodEnd->gt($endsOn)) {
                $periodEnd = $endsOn->copy();
            }

            $schedule[] = [
                'name' => sprintf(
                    'Laporan %s %d · %s–%s',
                    $frequencyLabel,
                    $sequence,
                    $cursor->translatedFormat('M Y'),
                    $periodEnd->translatedFormat('M Y'),
                ),
                'starts_on' => $cursor->toDateString(),
                'ends_on' => $periodEnd->toDateString(),
                'due_on' => $periodEnd->copy()->addDays((int) $data['submissionGraceDays'])->toDateString(),
            ];

            $cursor = $periodEnd->copy()->addDay();
            $sequence++;
        }

        DB::transaction(function () use ($schedule, $data, $request) {
            foreach ($schedule as $item) {
                $period = new PostIncubationPeriod;
                $period->forceFill([
                    'inkubis_program_id' => $data['programId'],
                    ...$item,
                    'is_active' => true,
                    'created_by' => $request->user()->id,
                ])->save();
            }
        });

        return back()->with('success', count($schedule).' periode laporan '.$frequencyLabel.' berhasil dibuat.');
    }

    public function updatePeriod(Request $request, PostIncubationPeriod $period): RedirectResponse
    {
        if ($request->has('isActive') && ! $request->has('programId')) {
            $data = $request->validate(['isActive' => ['required', 'boolean']]);
            $period->forceFill(['is_active' => $data['isActive']])->save();

            return back()->with('success', $period->is_active ? 'Periode laporan diaktifkan.' : 'Periode laporan dinonaktifkan.');
        }

        $data = $this->validatedPeriodData($request, $period);
        $period->forceFill([
            'inkubis_program_id' => $data['programId'],
            'name' => $data['name'],
            'starts_on' => $data['startsOn'],
            'ends_on' => $data['endsOn'],
            'due_on' => $data['dueOn'],
        ])->save();

        return back()->with('success', 'Rentang periode laporan berhasil diperbarui.');
    }

    public function review(Request $request, PostIncubationReport $report): RedirectResponse
    {
        if ($report->status !== 'submitted') {
            throw ValidationException::withMessages(['status' => 'Hanya laporan yang sudah dikirim yang dapat diperiksa.']);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['revision_required', 'verified'])],
            'reviewNotes' => ['nullable', 'string', 'max:5000', Rule::requiredIf($request->input('status') === 'revision_required')],
        ]);

        if ($data['status'] === 'verified' && ! $report->hasCoreMetrics()) {
            throw ValidationException::withMessages(['status' => 'Laporan belum memiliki seluruh indikator utama.']);
        }

        $report->forceFill([
            'status' => $data['status'],
            'review_notes' => $data['reviewNotes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return back()->with('success', $data['status'] === 'verified' ? 'Laporan berhasil diverifikasi.' : 'Laporan dikembalikan untuk diperbaiki.');
    }

    private function serializeReport(PostIncubationReport $report): array
    {
        return [
            'id' => $report->id,
            'status' => $report->status,
            'periodId' => $report->post_incubation_period_id,
            'periodName' => $report->period?->name,
            'programName' => $report->period?->program?->nama_program,
            'tenantId' => $report->inkubis_tenant_id,
            'tenantName' => $report->tenant?->nama_tenant,
            'ownerName' => $report->tenant?->user?->name,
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
            'reviewerName' => $report->reviewer?->name,
        ];
    }

    private function chartValue(PostIncubationReport $report): array
    {
        return [
            'period' => $report->period?->name,
            'endsOn' => $report->period?->ends_on?->format('Y-m-d'),
            'revenue' => (float) $report->revenue_amount,
            'production' => (float) $report->production_quantity,
            'sold' => (float) $report->sold_quantity,
            'unit' => $report->production_unit,
            'employees' => $report->employee_count,
        ];
    }

    private function validatedPeriodData(Request $request, ?PostIncubationPeriod $period = null): array
    {
        $programId = $request->integer('programId');
        $data = $request->validate([
            'programId' => ['required', 'exists:inkubis_programs,id'],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('post_incubation_periods', 'name')
                    ->where('inkubis_program_id', $programId)
                    ->ignore($period?->id),
            ],
            'startsOn' => ['required', 'date'],
            'endsOn' => ['required', 'date', 'after_or_equal:startsOn'],
            'dueOn' => ['required', 'date', 'after_or_equal:endsOn'],
        ], [], [
            'programId' => 'program',
            'name' => 'nama periode',
            'startsOn' => 'tanggal mulai',
            'endsOn' => 'tanggal selesai',
            'dueOn' => 'batas pengiriman',
        ]);

        $startsOn = Carbon::parse($data['startsOn'])->startOfDay();
        $endsOn = Carbon::parse($data['endsOn'])->startOfDay();

        if ($endsOn->gt($startsOn->copy()->addYears(2))) {
            throw ValidationException::withMessages([
                'endsOn' => 'Satu rentang laporan tidak boleh lebih dari dua tahun. Buat beberapa periode agar perkembangan dapat dibandingkan.',
            ]);
        }

        $overlaps = PostIncubationPeriod::query()
            ->where('inkubis_program_id', $programId)
            ->when($period, fn ($query) => $query->where('id', '!=', $period->id))
            ->whereDate('starts_on', '<=', $data['endsOn'])
            ->whereDate('ends_on', '>=', $data['startsOn'])
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'startsOn' => 'Rentang ini bertumpang tindih dengan periode lain pada program yang sama.',
            ]);
        }

        return $data;
    }
}
