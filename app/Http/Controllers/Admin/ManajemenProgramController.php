<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisDocument;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\JadwalPendaftaran;
use App\Models\User;
use App\Support\DefaultProgressIndicators;
use App\Support\DriveDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManajemenProgramController extends Controller
{
    public function index()
    {
        return inertia('Admin/KelolaProgram', [
            'programs' => InkubisProgram::with(['stage', 'tenants', 'staffMembers:id,name,email'])->get(),
            'jadwalPendaftaran' => JadwalPendaftaran::with('inkubis')->get(),
            'stages' => InkubisStage::all(),
            'staffUsers' => User::query()->where('role', 'staff')->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function updateStaff(Request $request, InkubisProgram $program)
    {
        $data = $request->validate([
            'staff_ids' => ['present', 'array', 'max:50'],
            'staff_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'staff')),
            ],
        ]);

        DB::transaction(fn () => $program->staffMembers()->sync($data['staff_ids']));

        return redirect()->route('admin.kelola-program')->with('success', 'Penugasan staf berhasil diperbarui.');
    }

    private function programRules(?int $id = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:150', 'not_regex:~[\\\\/]|^\\.{1,2}$~', Rule::unique('inkubis_programs', 'nama_program')->ignore($id)],
            'deskripsi' => 'required|string|max:10000',
            'tanggal' => 'required|date',
            'isPraKewirausahaan' => 'required|boolean',
        ];
    }

    public function add(Request $request)
    {
        $data = $request->validate($this->programRules());
        $stage = InkubisStage::where('tahapan_inkubasi', $data['isPraKewirausahaan'] ? 'Pra-Kewirausahaan' : 'Pra-Inkubasi')->first();
        if (! $stage) {
            throw ValidationException::withMessages(['nama' => 'Data tahapan inkubasi belum tersedia.']);
        }

        try {
            DB::transaction(function () use ($data, $stage) {
                $disk = Storage::disk('google');
                if ($disk->directoryExists($data['nama'])) {
                    throw ValidationException::withMessages(['nama' => 'Folder dengan nama ini sudah ada. Gunakan nama program lain.']);
                }
                $program = new InkubisProgram;
                $program->nama_program = $data['nama'];
                $program->deskripsi = $data['deskripsi'];
                $program->tanggal_penyelenggaraan = $data['tanggal'];
                $program->pra_kewirausahaan = $data['isPraKewirausahaan'];
                $program->tahapan_inkubasi_id = $stage->id;
                $program->save();
                if (! $disk->makeDirectory($data['nama'])) {
                    throw new \RuntimeException('Folder program gagal dibuat.');
                }
                foreach (DriveDirectory::structure($program) as $directory) {
                    if (! $disk->directoryExists($directory) && ! $disk->makeDirectory($directory)) {
                        throw new \RuntimeException('Struktur folder program gagal dibuat.');
                    }
                }
                DefaultProgressIndicators::seedFor($program);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['storage' => 'Program belum tersimpan. Periksa koneksi Google Drive lalu coba lagi.']);
        }

        return redirect()->route('admin.kelola-program')->with('success', 'Program berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $program = InkubisProgram::findOrFail($id);
        $data = $request->validate([
            ...$this->programRules($program->id),
            'idTahapan' => 'required|exists:inkubis_stages,id',
        ]);
        $oldName = null;
        $moved = false;
        try {
            DB::transaction(function () use ($id, $data, &$oldName, &$moved) {
                $program = InkubisProgram::lockForUpdate()->findOrFail($id);
                $oldName = $program->nama_program;
                if ($oldName !== $data['nama']) {
                    $disk = Storage::disk('google');
                    if ($disk->directoryExists($data['nama'])) {
                        throw ValidationException::withMessages(['nama' => 'Folder tujuan sudah ada. Gunakan nama program lain.']);
                    }
                    if (! $disk->move($oldName, $data['nama'])) {
                        throw new \RuntimeException('Folder program gagal diganti nama.');
                    }
                    $moved = true;
                    foreach ([FormPendaftaran::class => 'dokumen_pendukungan', InkubisDocument::class => 'path_dokumen'] as $model => $column) {
                        foreach ($model::where('inkubis_program_id', $program->id)->get() as $record) {
                            if (str_starts_with($record->$column, $oldName.'/')) {
                                $record->$column = $data['nama'].substr($record->$column, strlen($oldName));
                                $record->save();
                            }
                        }
                    }
                    foreach (\App\Models\InkubisProgressEvidence::whereHas('report', fn ($query) => $query->where('inkubis_program_id', $program->id))->get() as $evidence) {
                        if (str_starts_with($evidence->path, $oldName.'/')) {
                            $evidence->path = $data['nama'].substr($evidence->path, strlen($oldName));
                            $evidence->save();
                        }
                    }
                }
                $program->nama_program = $data['nama'];
                $program->deskripsi = $data['deskripsi'];
                $program->tanggal_penyelenggaraan = $data['tanggal'];
                $program->pra_kewirausahaan = $data['isPraKewirausahaan'];
                $program->tahapan_inkubasi_id = $data['idTahapan'];
                $program->save();
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            $restored = true;
            if ($moved) {
                try {
                    $restored = Storage::disk('google')->move($data['nama'], $oldName);
                } catch (Throwable $restoreError) {
                    report($restoreError);
                    $restored = false;
                }
            }
            throw ValidationException::withMessages(['storage' => $restored
                ? 'Perubahan belum tersimpan. Periksa koneksi penyimpanan lalu coba lagi.'
                : 'Perubahan database dibatalkan, tetapi folder Drive perlu diperiksa oleh pengelola.']);
        }

        return redirect()->route('admin.kelola-program')->with('success', 'Program berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $program = InkubisProgram::findOrFail($id);
        if ($program->tenants()->exists() || $program->registrationForms()->exists() || $program->documents()->exists()) {
            throw ValidationException::withMessages(['program' => 'Program masih memiliki tenant, pendaftaran, atau dokumen.']);
        }
        $program->delete();

        return redirect()->route('admin.kelola-program')->with('success', 'Program berhasil dihapus.');
    }

    private function scheduleRules(): array
    {
        return [
            'tanggal_buka' => 'required|date',
            'tanggal_tutup' => 'required|date|after:tanggal_buka',
            'status' => 'required|in:buka,tutup',
        ];
    }

    public function addPendaftaran(Request $request)
    {
        $data = $request->validate([
            ...$this->scheduleRules(),
            'program_id' => 'required|exists:inkubis_programs,id',
        ]);
        $pendaftaran = new JadwalPendaftaran;
        $pendaftaran->inkubis_program_id = $data['program_id'];
        $pendaftaran->tanggal_buka = $data['tanggal_buka'];
        $pendaftaran->tanggal_tutup = $data['tanggal_tutup'];
        $pendaftaran->status = $data['status'];
        $pendaftaran->save();

        return redirect()->route('admin.kelola-program')->with('success', 'Jadwal pendaftaran berhasil disimpan.');
    }

    public function updatePendaftaran(Request $request, $id)
    {
        $pendaftaran = JadwalPendaftaran::findOrFail($id);
        $data = $request->validate($this->scheduleRules());
        $pendaftaran->tanggal_buka = $data['tanggal_buka'];
        $pendaftaran->tanggal_tutup = $data['tanggal_tutup'];
        $pendaftaran->status = $data['status'];
        $pendaftaran->save();

        return redirect()->route('admin.kelola-program')->with('success', 'Jadwal pendaftaran berhasil diperbarui.');
    }
}
