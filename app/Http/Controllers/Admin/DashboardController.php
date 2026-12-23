<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Support\ProgramStageSynchronizer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        ProgramStageSynchronizer::synchronize();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'in_review', 'awaiting_final', 'accepted', 'rejected', 'all'])],
            'program' => ['nullable', 'integer', 'exists:inkubis_programs,id'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50])],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? 'active';
        $programId = isset($filters['program']) ? (int) $filters['program'] : null;
        $perPage = (int) ($filters['per_page'] ?? 10);

        $registrations = FormPendaftaran::query()->with([
            'user:id,name,email',
            'inkubis:id,nama_program',
            'stages:id,form_pendaftaran_id,stage,status,scheduled_at',
        ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('nama_tenant', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like))
                        ->orWhereHas('inkubis', fn ($program) => $program->where('nama_program', 'like', $like));
                });
            })
            ->when($programId, fn ($query) => $query->where('inkubis_program_id', $programId))
            ->when($status === 'active', fn ($query) => $query->whereIn('status', ['in_review', 'awaiting_final']))
            ->when(! in_array($status, ['active', 'all'], true), fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'awaiting_final' THEN 0 WHEN status = 'in_review' THEN 1 ELSE 2 END")
            ->latest('submitted_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return inertia('Admin/SelectionDashboard', [
            'totals' => [
                'tenants' => InkubisTenant::count(),
                'registrations' => FormPendaftaran::count(),
                'inReview' => FormPendaftaran::where('status', 'in_review')->count(),
                'awaitingFinal' => FormPendaftaran::where('status', 'awaiting_final')->count(),
                'accepted' => FormPendaftaran::where('status', 'accepted')->count(),
                'rejected' => FormPendaftaran::where('status', 'rejected')->count(),
                'programs' => InkubisProgram::count(),
                'openRegistrations' => JadwalPendaftaran::open()->count(),
            ],
            'registrations' => $registrations,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'program' => $programId,
                'perPage' => $perPage,
            ],
            'programs' => InkubisProgram::orderByDesc('tanggal_penyelenggaraan')->get(['id', 'nama_program']),
        ]);
    }
}
