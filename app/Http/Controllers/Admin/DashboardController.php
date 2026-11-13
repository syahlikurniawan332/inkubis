<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Support\RegistrationSelectionSummary;

class DashboardController extends Controller
{
    public function index()
    {
        $registrations = FormPendaftaran::with([
            'user:id,name,email',
            'inkubis:id,nama_program',
            'inkubis.selectionCriteria',
            'assessors:id,name,email',
            'assessments.assessor:id,name,email',
            'assessments.scores.criterion:id,inkubis_program_id,name,weight,active',
        ])->latest()->get()->map(function ($registration) {
            $data = $registration->toArray();
            $data['selection'] = RegistrationSelectionSummary::calculate($registration);

            return $data;
        });

        return inertia('Admin/Dashboard', [
            'totals' => [
                'tenants' => InkubisTenant::count(),
                'registrations' => FormPendaftaran::count(),
                'programs' => InkubisProgram::count(),
                'openRegistrations' => JadwalPendaftaran::open()->count(),
            ],
            'recentApplicants' => $registrations,
            'programs' => InkubisProgram::latest()->limit(5)->get(['id', 'nama_program']),
        ]);
    }
}
