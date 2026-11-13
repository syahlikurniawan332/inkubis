<?php

namespace App\Http\Controllers;

use App\Models\FormPendaftaran;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Support\DriveDirectory;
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

        return inertia('FormPendaftaran', [
            'program' => $program->load('inkubis'),
            'businessClusters' => InkubisTenant::BUSINESS_CLUSTERS,
        ]);
    }

    public function submit(Request $request, JadwalPendaftaran $program)
    {
        abort_unless($program->isOpen(), 403, 'Pendaftaran belum dibuka atau sudah ditutup.');

        $data = $request->validate([
            'namaTenant' => 'required|string|max:255',
            'jenisProduk' => ['required', Rule::in(InkubisTenant::BUSINESS_CLUSTERS)],
            'deskripsi' => 'required|string|max:5000',
            'email' => 'required|email|max:255',
            'noHp' => 'required|string|max:30|regex:/^[+0-9() .-]+$/',
            'dokumen' => 'required|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
        ]);

        $path = null;
        try {
            DB::transaction(function () use ($request, $program, $data, &$path) {
                $jadwal = JadwalPendaftaran::lockForUpdate()->findOrFail($program->id);
                abort_unless($jadwal->isOpen(), 403, 'Pendaftaran sudah ditutup.');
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
                $form->jadwal_pendaftaran_id = $jadwal->id;
                $form->user_id = $request->user()->id;
                $form->inkubis_program_id = $inkubis->id;
                $form->nama_tenant = $data['namaTenant'];
                $form->jenis_produk = $data['jenisProduk'];
                $form->deskripsi = $data['deskripsi'];
                $form->email = $data['email'];
                $form->no_hp = $data['noHp'];
                $form->dokumen_pendukungan = $path;
                $form->save();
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

        return redirect()->route('welcome')->with('success', 'Pendaftaran berhasil disimpan.');
    }
}
