<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\User;
use App\Support\ProgramStageSynchronizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class PendaftaranController extends Controller
{
    public function show(FormPendaftaran $registration)
    {
        return inertia('Admin/RegistrationShow', [
            'registration' => $registration->load([
                'user:id,name,email',
                'inkubis:id,nama_program',
                'stages.reviewer:id,name',
                'histories' => fn ($query) => $query->with('actor:id,name')->latest(),
            ]),
        ]);
    }

    public function reviewDocuments(Request $request, FormPendaftaran $registration)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['passed', 'revision_required', 'failed'])],
            'public_notes' => 'required_unless:status,passed|nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($request, $registration, $data) {
            $form = FormPendaftaran::lockForUpdate()->findOrFail($registration->id);
            $this->assertActiveStage($form, 'documents');
            $stage = $form->stages()->where('stage', 'documents')->lockForUpdate()->firstOrFail();
            $stage->forceFill([
                'status' => $data['status'],
                'public_notes' => $data['status'] === 'passed' ? null : $data['public_notes'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            if ($data['status'] === 'passed') {
                $form->forceFill(['current_stage' => 'interview'])->save();
            } elseif ($data['status'] === 'failed') {
                $this->reject($form, $request, $data['public_notes']);
            }

            $this->record($form, $request, 'documents_reviewed', 'documents', $data['status'],
                $data['status'] === 'passed' ? 'Berkas dinyatakan lengkap. Tahap wawancara dapat dijadwalkan.' : ($data['public_notes'] ?? 'Pemeriksaan berkas selesai.'));
        });
        ProgramStageSynchronizer::synchronize();

        return back()->with('success', 'Hasil pemeriksaan berkas berhasil disimpan.');
    }

    public function scheduleInterview(Request $request, FormPendaftaran $registration)
    {
        $data = $request->validate([
            'scheduled_at' => 'required|date|after_or_equal:today',
            'location' => 'required|string|max:255',
            'public_notes' => 'nullable|string|max:2000',
        ]);

        $this->scheduleStage($request, $registration, 'interview', $data, 'Wawancara telah dijadwalkan.');

        return back()->with('success', 'Jadwal wawancara berhasil disimpan.');
    }

    public function decideInterview(Request $request, FormPendaftaran $registration)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['passed', 'failed'])],
            'public_notes' => 'required|string|max:2000',
        ]);

        $this->decideStage($request, $registration, 'interview', 'field_validation', $data,
            'Hasil wawancara berhasil disimpan.');

        return back()->with('success', 'Hasil wawancara berhasil disimpan.');
    }

    public function decideFieldVisit(Request $request, FormPendaftaran $registration)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['passed', 'failed'])],
            'public_notes' => 'required|string|max:2000',
        ]);

        $this->decideStage(
            $request,
            $registration,
            'field_validation',
            'final_decision',
            $data,
            'Hasil validasi lapangan berhasil disimpan.',
            ['pending', 'scheduled', 'in_progress'],
        );

        return back()->with('success', 'Hasil validasi lapangan berhasil disimpan.');
    }

    public function finalize(Request $request, FormPendaftaran $registration)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'rejection_reason' => 'required_if:status,rejected|nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($registration, $data, $request) {
            $form = FormPendaftaran::lockForUpdate()->findOrFail($registration->id);
            if ($form->status !== 'awaiting_final' || $form->current_stage !== 'final_decision') {
                throw ValidationException::withMessages(['decision' => 'Pendaftaran belum siap untuk keputusan akhir.']);
            }

            if ($data['status'] === 'accepted') {
                $passedStages = $form->stages()->where('status', 'passed')->count();
                if ($passedStages !== 3) {
                    throw ValidationException::withMessages(['decision' => 'Ketiga tahap seleksi harus lulus sebelum peserta ditetapkan sebagai tenant.']);
                }

                $user = User::lockForUpdate()->findOrFail($form->user_id);
                if ($user->role !== 'user' || $user->tenant()->exists()) {
                    throw ValidationException::withMessages(['decision' => 'Akun pendaftar tidak dapat diangkat menjadi tenant.']);
                }

                $incubationStage = InkubisStage::query()
                    ->where('tahapan_inkubasi', InkubisProgram::STAGE_INCUBATION)
                    ->lockForUpdate()
                    ->first();
                if (! $incubationStage) {
                    throw ValidationException::withMessages([
                        'decision' => 'Tahap Masa-Inkubasi belum tersedia. Lengkapi data tahapan sebelum menerima tenant.',
                    ]);
                }

                $tenant = new InkubisTenant;
                $tenant->forceFill([
                    'user_id' => $user->id,
                    'inkubis_program_id' => $form->inkubis_program_id,
                    'source_registration_id' => $form->id,
                    'tahapan_inkubasi_id' => $incubationStage->id,
                    'nama_tenant' => $form->nama_tenant,
                    'brand_name' => $form->nama_tenant,
                    'jenis_produk' => $form->jenis_produk,
                    'deskripsi' => $form->deskripsi,
                    'email' => $form->email,
                    'phone' => $form->no_hp,
                ])->save();

                $user->forceFill(['role' => 'tenant'])->save();
                $form->forceFill([
                    'status' => 'accepted',
                    'current_stage' => 'completed',
                    'accepted_at' => now(),
                    'rejection_reason' => null,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                ])->save();
                $description = 'Peserta ditetapkan sebagai tenant dan akses tenant telah diaktifkan.';
            } else {
                $this->reject($form, $request, $data['rejection_reason']);
                $description = $data['rejection_reason'];
            }

            $this->record($form, $request, 'final_decision', 'final_decision', $data['status'], $description);
        });
        ProgramStageSynchronizer::synchronize();

        return redirect()->route('admin.registrations.show', $registration)
            ->with('success', $data['status'] === 'accepted' ? 'Peserta resmi ditetapkan sebagai tenant.' : 'Pendaftaran ditolak.');
    }

    public function download(Request $request, FormPendaftaran $registration)
    {
        abort_unless($request->user()->role === 'super_admin' || $registration->user_id === $request->user()->id, 403);
        try {
            $content = Storage::disk('google')->get($registration->dokumen_pendukungan);
            if ($content === null) {
                throw new \RuntimeException('Berkas pendaftaran tidak ditemukan.');
            }

            return response($content)->header('Content-Type', 'application/octet-stream')
                ->header('Content-Disposition', 'attachment; filename="pendaftaran-'.$registration->id.'.'.pathinfo($registration->dokumen_pendukungan, PATHINFO_EXTENSION).'"')
                ->header('X-Content-Type-Options', 'nosniff')->header('Cache-Control', 'private, no-store');
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Dokumen belum dapat diunduh. Periksa koneksi Google Drive dan coba lagi.'], 503);
        }
    }

    private function scheduleStage(Request $request, FormPendaftaran $registration, string $stageName, array $data, string $description): void
    {
        DB::transaction(function () use ($request, $registration, $stageName, $data, $description) {
            $form = FormPendaftaran::lockForUpdate()->findOrFail($registration->id);
            $this->assertActiveStage($form, $stageName);
            $stage = $form->stages()->where('stage', $stageName)->lockForUpdate()->firstOrFail();
            if (! in_array($stage->status, ['pending', 'scheduled'])) {
                throw ValidationException::withMessages(['stage' => 'Tahap ini tidak dapat dijadwalkan.']);
            }
            $stage->forceFill([
                'status' => 'scheduled',
                'scheduled_at' => $data['scheduled_at'],
                'location' => $data['location'],
                'public_notes' => $data['public_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();
            $this->record($form, $request, $stageName.'_scheduled', $stageName, 'scheduled', $description);
        });
    }

    private function decideStage(Request $request, FormPendaftaran $registration, string $stageName, string $nextStage, array $data, string $successDescription, array $allowedStatuses = ['scheduled', 'in_progress']): void
    {
        DB::transaction(function () use ($request, $registration, $stageName, $nextStage, $data, $successDescription, $allowedStatuses) {
            $form = FormPendaftaran::lockForUpdate()->findOrFail($registration->id);
            $this->assertActiveStage($form, $stageName);
            $stage = $form->stages()->where('stage', $stageName)->lockForUpdate()->firstOrFail();
            if (! in_array($stage->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages(['stage' => 'Tahap ini belum siap untuk dinilai.']);
            }
            $stage->forceFill([
                'status' => $data['status'],
                'public_notes' => $data['public_notes'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            if ($data['status'] === 'passed') {
                $form->forceFill([
                    'current_stage' => $nextStage,
                    'status' => $nextStage === 'final_decision' ? 'awaiting_final' : 'in_review',
                ])->save();
            } else {
                $this->reject($form, $request, $data['public_notes']);
            }
            $this->record($form, $request, $stageName.'_decided', $stageName, $data['status'],
                $data['status'] === 'passed' ? $successDescription : $data['public_notes']);
        });
        ProgramStageSynchronizer::synchronize();
    }

    private function assertActiveStage(FormPendaftaran $form, string $stage): void
    {
        if ($form->status !== 'in_review' || $form->current_stage !== $stage) {
            throw ValidationException::withMessages(['stage' => 'Tahap ini bukan tahap seleksi yang sedang aktif.']);
        }
    }

    private function reject(FormPendaftaran $form, Request $request, string $reason): void
    {
        $form->forceFill([
            'status' => 'rejected',
            'current_stage' => 'completed',
            'rejection_reason' => $reason,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();
    }

    private function record(FormPendaftaran $form, Request $request, string $event, string $stage, string $status, string $description): void
    {
        $form->histories()->create([
            'actor_id' => $request->user()->id,
            'event' => $event,
            'stage' => $stage,
            'status' => $status,
            'description' => $description,
        ]);
    }
}
