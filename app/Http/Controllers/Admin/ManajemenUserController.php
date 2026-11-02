<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InkubisProgram;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManajemenUserController extends Controller
{
    public function index()
    {
        $users = User::with(['tenant'])
            ->select('id', 'name', 'email', 'role')
            ->get();

        $programs = InkubisProgram::select('id', 'nama_program')->get();

        return inertia('Admin/KelolaUser', [
            'users' => $users,
            'programs' => $programs,
        ]);
    }

    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => 'required|in:super_admin,admin,staff,tenant,user',
            'inkubator_id' => 'required_if:role,tenant|nullable|exists:inkubis_programs,id',
        ]);

        DB::transaction(function () use ($user, $data, $request) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $tenant = $user->tenant()->first();
            if ($data['role'] === 'tenant' && ! $tenant) {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Terima pendaftaran melalui Dashboard Admin untuk mengaktifkan tenant.']);
            }
            if ($tenant && $data['role'] !== 'tenant') {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Akun masih terhubung ke tenant. Role tidak dapat diubah melalui formulir ini.']);
            }
            if ($tenant && (int) $data['inkubator_id'] !== $tenant->inkubis_program_id) {
                throw \Illuminate\Validation\ValidationException::withMessages(['inkubator_id' => 'Tenant sudah terhubung ke program. Pemindahan program tidak tersedia.']);
            }
            if ($user->id === $request->user()->id && $data['role'] !== $user->role) {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Role akun yang sedang digunakan tidak dapat diubah sendiri.']);
            }
            $user->role = $data['role'];
            $user->save();
        });

        return redirect()->route('admin.kelola-user')->with('success', 'Role pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === request()->user()->id || $user->tenant()->exists()
            || \App\Models\FormPendaftaran::where('user_id', $user->id)->exists()
            || \App\Models\InkubisDocument::where('user_id', $user->id)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['user' => 'Akun yang sedang digunakan atau masih terkait data program tidak dapat dihapus.']);
        }
        $user->delete();

        return redirect()->route('admin.kelola-user')->with('success', 'Pengguna berhasil dihapus.');
    }
}
