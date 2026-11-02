<?php

namespace App\Http\Controllers;

use App\Models\JadwalPendaftaran;
use App\Models\LearningStage;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function dashboard(Request $request)
    {
        $role = $request->user()->role;

        return match ($role) {
            'super_admin', 'admin' => redirect()->route('admin.dashboard'),
            'staff' => redirect()->route('staff.dashboard'),
            'tenant' => redirect()->route('tenant.dashboard'),
            default => redirect()->route('welcome')
        };
    }

    public function welcome(Request $request)
    {
        $programOpen = JadwalPendaftaran::with('inkubis')
            ->open()->orderBy('tanggal_tutup')->orderBy('id')
            ->first();

        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
            'programOpen' => $programOpen,
            'learningStages' => LearningStage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'myRegistrations' => $request->user() ? \App\Models\FormPendaftaran::where('user_id', $request->user()->id)
                ->with('inkubis:id,nama_program')->latest()->get(['id', 'inkubis_program_id', 'jadwal_pendaftaran_id', 'status', 'rejection_reason', 'created_at']) : [],
        ]);
    }
}
