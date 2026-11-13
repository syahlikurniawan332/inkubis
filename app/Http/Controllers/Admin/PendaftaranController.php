<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormPendaftaran;
use App\Models\InkubisTenant;
use App\Models\User;
use App\Support\RegistrationSelectionSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PendaftaranController extends Controller
{
    public function decide(Request $request, FormPendaftaran $registration)
    {
        $data = $request->validate([
            'status' => 'required|in:accepted,rejected',
            'rejection_reason' => 'required_if:status,rejected|nullable|string|max:1000',
        ]);
        try {
            DB::transaction(function () use ($registration, $data, $request) {
                $form = FormPendaftaran::lockForUpdate()->findOrFail($registration->id);
                if ($form->status !== 'pending') {
                    throw ValidationException::withMessages(['decision' => 'Pendaftaran ini sudah diputuskan. Muat ulang daftar.']);
                }
                $selection = RegistrationSelectionSummary::calculate($form);
                if ($selection['criteria_count'] > 0 && ! $selection['complete']) {
                    throw ValidationException::withMessages(['decision' => 'Keputusan belum dapat dibuat. Lengkapi rubrik, penugasan penilai, dan seluruh penilaian terlebih dahulu.']);
                }
                if ($data['status'] === 'accepted') {
                    $user = User::lockForUpdate()->findOrFail($form->user_id);
                    if ($user->role !== 'user') {
                        throw ValidationException::withMessages(['decision' => 'Akun ini bukan lagi akun calon peserta. Periksa data pengguna.']);
                    }
                    if ($user->tenant()->exists()) {
                        throw ValidationException::withMessages(['decision' => 'Akun sudah terhubung ke tenant. Program tidak dipindahkan.']);
                    }
                    $tenant = new InkubisTenant;
                    $tenant->user_id = $user->id;
                    $tenant->inkubis_program_id = $form->inkubis_program_id;
                    $tenant->nama_tenant = $form->nama_tenant;
                    $tenant->brand_name = $form->nama_tenant;
                    $tenant->jenis_produk = $form->jenis_produk;
                    $tenant->deskripsi = $form->deskripsi;
                    $tenant->email = $form->email;
                    $tenant->phone = $form->no_hp;
                    $tenant->save();
                    $user->role = 'tenant';
                    $user->save();
                }
                $form->status = $data['status'];
                $form->rejection_reason = $data['status'] === 'rejected' ? $data['rejection_reason'] : null;
                $form->reviewed_by = $request->user()->id;
                $form->reviewed_at = now();
                $form->save();
            });

        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['decision' => 'Keputusan belum tersimpan. Coba lagi.']);
        }

        return back()->with('success', $data['status'] === 'accepted' ? 'Pendaftar diterima dan akun tenant sudah aktif.' : 'Pendaftaran ditolak. Alasan dapat dilihat pendaftar.');
    }

    public function download(Request $request, FormPendaftaran $registration)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'super_admin']) || $registration->user_id === $request->user()->id, 403);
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
}
