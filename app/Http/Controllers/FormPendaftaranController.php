<?php

namespace App\Http\Controllers;

use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisRegistrationStage;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Support\DriveDirectory;
use App\Support\ProgramStageSynchronizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class FormPendaftaranController extends Controller
{
    public function index(JadwalPendaftaran $program)
    {
        abort_unless($program->isOpen(), 403, 'Pendaftaran belum dibuka atau sudah ditutup.');
        $this->ensureRegistrationStage($program);

        return inertia('FormPendaftaran', [
            'program' => $program->load('inkubis.stage'),
            'businessClusters' => InkubisTenant::BUSINESS_CLUSTERS,
            'documentRequirements' => FormPendaftaran::DOCUMENT_REQUIREMENTS,
        ]);
    }

    public function show(Request $request, FormPendaftaran $registration)
    {
        abort_unless($registration->user_id === $request->user()->id, 403);
        ProgramStageSynchronizer::synchronize();

        return inertia('Applications/Show', [
            'participantStage' => $registration->status === 'accepted'
                ? InkubisProgram::STAGE_INCUBATION
                : InkubisProgram::STAGE_PRE_INCUBATION,
            'registration' => $registration->load([
                'inkubis:id,nama_program,tahapan_inkubasi_id',
                'inkubis.stage:id,tahapan_inkubasi',
                'stages',
                'histories' => fn ($query) => $query->with('actor:id,name')->latest(),
            ]),
            'documentRequirements' => FormPendaftaran::DOCUMENT_REQUIREMENTS,
        ]);
    }

    public function submit(Request $request, JadwalPendaftaran $program)
    {
        abort_unless($program->isOpen(), 403, 'Pendaftaran belum dibuka atau sudah ditutup.');
        $this->ensureRegistrationStage($program);

        $data = $request->validate([
            'namaTenant' => 'required|string|max:255',
            'jenisProduk' => ['required', Rule::in(InkubisTenant::BUSINESS_CLUSTERS)],
            'deskripsi' => 'required|string|max:5000',
            'email' => 'required|email|max:255',
            'noHp' => 'required|string|max:30|regex:/^[+0-9() .-]+$/',
            'dokumen' => 'required|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
        ]);

        $path = null;
        $form = null;
        try {
            DB::transaction(function () use ($request, $program, $data, &$path, &$form) {
                $jadwal = JadwalPendaftaran::lockForUpdate()->findOrFail($program->id);
                abort_unless($jadwal->isOpen(), 403, 'Pendaftaran sudah ditutup.');
                $this->ensureRegistrationStage($jadwal);
                if (FormPendaftaran::where('user_id', $request->user()->id)->where('jadwal_pendaftaran_id', $jadwal->id)->exists()) {
                    throw ValidationException::withMessages(['pendaftaran' => 'Anda sudah mendaftar pada jadwal ini. Lihat status di halaman depan.']);
                }
                $account = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);
                if ($account->tenant()->exists()) {
                    throw ValidationException::withMessages(['pendaftaran' => 'Akun Anda sudah terhubung ke program. Buka dashboard tenant.']);
                }
                if ($account->role !== 'user') {
                    throw ValidationException::withMessages(['pendaftaran' => 'Pendaftaran program hanya untuk akun peserta.']);
                }
                $inkubis = $jadwal->inkubis()->lockForUpdate()->firstOrFail();
                $file = $request->file('dokumen');
                $directory = DriveDirectory::registration($inkubis, $account);
                $path = $directory.'/'.$file->hashName();
                $disk = Storage::disk('google');
                if (! $disk->directoryExists($directory)) {
                    $disk->makeDirectory($directory);
                }
                if (! $disk->put($path, file_get_contents($file->getRealPath()))) {
                    throw new \RuntimeException('Unggah dokumen gagal.');
                }

                $form = new FormPendaftaran;
                $form->forceFill([
                    'jadwal_pendaftaran_id' => $jadwal->id,
                    'user_id' => $account->id,
                    'inkubis_program_id' => $inkubis->id,
                    'nama_tenant' => $data['namaTenant'],
                    'jenis_produk' => $data['jenisProduk'],
                    'deskripsi' => $data['deskripsi'],
                    'email' => $data['email'],
                    'no_hp' => $data['noHp'],
                    'dokumen_pendukungan' => $path,
                    'dokumen_original_name' => $file->getClientOriginalName(),
                    'status' => 'in_review',
                    'current_stage' => 'documents',
                    'submitted_at' => now(),
                ])->save();

                foreach (InkubisRegistrationStage::STAGES as $stage) {
                    $form->stages()->create([
                        'stage' => $stage,
                        'status' => $stage === 'documents' ? 'in_progress' : 'pending',
                    ]);
                }
                $form->histories()->create([
                    'actor_id' => $account->id,
                    'event' => 'submitted',
                    'stage' => 'documents',
                    'status' => 'in_progress',
                    'description' => 'Pendaftaran dikirim dan menunggu pemeriksaan kelengkapan berkas.',
                ]);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            if ($path) {
                try {
                    if (! Storage::disk('google')->delete($path)) {
                        report(new \RuntimeException('Gagal membersihkan unggahan pendaftaran: '.$path));
                    }
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            throw ValidationException::withMessages([
                'dokumen' => 'Pendaftaran belum tersimpan. Periksa koneksi penyimpanan lalu coba lagi.',
            ]);
        }

        return redirect()->route('applications.show', $form)->with('success', 'Pendaftaran berhasil dikirim. Progres seleksi dapat dipantau di halaman ini.');
    }

    public function resubmitDocuments(Request $request, FormPendaftaran $registration)
    {
        abort_unless($registration->user_id === $request->user()->id && $request->user()->role === 'user', 403);
        $stage = $registration->stages()->where('stage', 'documents')->firstOrFail();
        if ($stage->status !== 'revision_required' || $registration->status !== 'in_review') {
            throw ValidationException::withMessages(['dokumen' => 'Berkas saat ini tidak sedang menunggu perbaikan.']);
        }

        $data = $request->validate(['dokumen' => 'required|file|mimes:pdf,doc,docx,xls,xlsx|max:10240']);
        $registration->load('inkubis', 'user');
        $file = $data['dokumen'];
        $directory = DriveDirectory::registration($registration->inkubis, $registration->user);
        $newPath = $directory.'/'.$file->hashName();
        $oldPath = $registration->dokumen_pendukungan;

        try {
            $disk = Storage::disk('google');
            if (! $disk->directoryExists($directory)) {
                $disk->makeDirectory($directory);
            }
            if (! $disk->put($newPath, file_get_contents($file->getRealPath()))) {
                throw new \RuntimeException('Unggah dokumen gagal.');
            }

            DB::transaction(function () use ($request, $registration, $stage, $newPath, $file) {
                $registration->forceFill([
                    'dokumen_pendukungan' => $newPath,
                    'dokumen_original_name' => $file->getClientOriginalName(),
                ])->save();
                $stage->forceFill(['status' => 'in_progress', 'reviewed_by' => null, 'reviewed_at' => null])->save();
                $registration->histories()->create([
                    'actor_id' => $request->user()->id,
                    'event' => 'documents_resubmitted',
                    'stage' => 'documents',
                    'status' => 'in_progress',
                    'description' => 'Berkas perbaikan telah dikirim untuk diperiksa kembali.',
                ]);
            });

            if ($oldPath !== $newPath) {
                $disk->delete($oldPath);
            }
        } catch (Throwable $e) {
            report($e);
            try {
                Storage::disk('google')->delete($newPath);
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }
            throw ValidationException::withMessages(['dokumen' => 'Berkas perbaikan belum tersimpan. Coba lagi.']);
        }

        return back()->with('success', 'Berkas perbaikan berhasil dikirim.');
    }

    private function ensureRegistrationStage(JadwalPendaftaran $schedule): void
    {
        $schedule->loadMissing('inkubis.stage');
        abort_unless(
            $schedule->inkubis?->acceptsRegistration(),
            403,
            'Program tidak sedang berada pada tahap penerimaan peserta.'
        );
    }
}
