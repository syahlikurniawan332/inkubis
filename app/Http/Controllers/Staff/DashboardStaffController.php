<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\InkubisDocument;
use App\Models\InkubisMentoringNote;
use App\Models\InkubisProgressReport;
use App\Models\InkubisTenant;
use App\Support\TenantProfileCompleteness;
use Illuminate\Http\Request;

class DashboardStaffController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $programs = $user->staffPrograms()->with('stage')
            ->withCount(['tenants', 'documents', 'documents as pending_documents_count' => fn ($query) => $query->whereNull('validated_at'), 'progressReports as pending_progress_reports_count' => fn ($query) => $query->where('status', 'submitted')])
            ->orderByDesc('tanggal_penyelenggaraan')->get();
        $programIds = $programs->pluck('id');
        $documents = InkubisDocument::visibleTo($user)->whereIn('inkubis_program_id', $programIds);
        $pendingDocuments = (clone $documents)->whereNull('validated_at')
            ->with(['program:id,nama_program', 'stage:id,tahapan_inkubasi', 'uploader:id,name'])
            ->latest()->limit(8)->get()->map(fn ($document) => [
                'id' => $document->id,
                'title' => $document->title,
                'program_id' => $document->inkubis_program_id,
                'program' => $document->program?->nama_program,
                'stage_id' => $document->tahapan_inkubasi_id,
                'stage' => $document->stage?->tahapan_inkubasi,
                'uploader' => $document->uploader?->name,
                'date' => $document->created_at->format('d M Y, H:i'),
            ]);
        $tenants = InkubisTenant::query()->whereIn('inkubis_program_id', $programIds)
            ->with(['inkubis:id,nama_program', 'user:id,name'])->get();
        $tenantProgress = $tenants->map(function ($tenant) {
            $completeness = TenantProfileCompleteness::calculate($tenant);

            return [
                'id' => $tenant->id,
                'program_id' => $tenant->inkubis_program_id,
                'name' => $tenant->nama_tenant,
                'owner' => $tenant->user?->name,
                'program' => $tenant->inkubis?->nama_program,
                'score' => $completeness['score'],
                'missing_count' => $completeness['missingCount'],
            ];
        })->sortBy('score')->values()->take(8);

        return inertia('Staff/Dashboard', [
            'programs' => $programs,
            'user' => $user,
            'totals' => [
                'programs' => $programs->count(),
                'tenants' => $tenants->count(),
                'pendingDocuments' => (clone $documents)->whereNull('validated_at')->count(),
                'pendingReports' => InkubisProgressReport::query()->whereIn('inkubis_program_id', $programIds)->where('status', 'submitted')->count(),
                'mentoringThisMonth' => InkubisMentoringNote::query()->where('staff_id', $user->id)
                    ->whereBetween('activity_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
            ],
            'pendingDocuments' => $pendingDocuments,
            'tenantProgress' => $tenantProgress,
        ]);
    }
}
