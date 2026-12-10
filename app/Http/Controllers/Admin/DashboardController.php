<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisFormalEvaluation;
use App\Models\InkubisProgressReport;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Support\ProgramStageSynchronizer;

class DashboardController extends Controller
{
    public function index()
    {
        ProgramStageSynchronizer::synchronize();

        $registrations = FormPendaftaran::with([
            'user:id,name,email',
            'inkubis:id,nama_program',
            'stages:id,form_pendaftaran_id,stage,status,scheduled_at',
        ])->latest()->get();

        return inertia('Admin/SelectionDashboard', [
            'totals' => [
                'tenants' => InkubisTenant::count(),
                'registrations' => FormPendaftaran::count(),
                'inReview' => FormPendaftaran::where('status', 'in_review')->count(),
                'awaitingFinal' => FormPendaftaran::where('status', 'awaiting_final')->count(),
                'programs' => InkubisProgram::count(),
                'openRegistrations' => JadwalPendaftaran::open()->count(),
                'reportsWaiting' => InkubisProgressReport::where('status', 'submitted')->count(),
                'evaluationsWaiting' => InkubisFormalEvaluation::where('status', 'submitted')->count(),
                'evaluationsRevision' => InkubisFormalEvaluation::where('status', 'revision')->count(),
            ],
            'recentApplicants' => $registrations,
            'programs' => InkubisProgram::latest()->limit(5)->get(['id', 'nama_program']),
        ]);
    }
}
