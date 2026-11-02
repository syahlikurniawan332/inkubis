<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;

class DashboardController extends Controller
{
    public function index()
    {
        return inertia('Admin/Dashboard', [
            'totals' => [
                'tenants' => InkubisTenant::count(),
                'registrations' => FormPendaftaran::count(),
                'programs' => InkubisProgram::count(),
                'openRegistrations' => JadwalPendaftaran::open()->count(),
            ],
            'recentApplicants' => FormPendaftaran::with(['user:id,name,email', 'inkubis:id,nama_program'])->latest()->get(),
            'programs' => InkubisProgram::latest()->limit(5)->get(['id', 'nama_program']),
        ]);
    }
}
