<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InkubisProgram;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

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
        if ($request->has('email')) {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        }
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => 'required|in:admin,staff,user',
        ]);

        DB::transaction(function () use ($user, $data, $request) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $tenant = $user->tenant()->first();
            if ($user->id === $request->user()->id && $data['role'] !== $user->role) {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Role akun yang sedang digunakan tidak dapat diubah sendiri.']);
            }
            if ($user->role === 'super_admin') {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Akun Super Admin dibuat dan dipelihara melalui sistem, bukan halaman ini.']);
            }
            if ($tenant || $user->role === 'tenant') {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Role Tenant hanya dikelola melalui proses penerimaan pendaftaran.']);
            }
            if ($user->role === 'user' && $data['role'] !== 'user'
                && \App\Models\FormPendaftaran::where('user_id', $user->id)->where('status', 'pending')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Akun masih memiliki pendaftaran yang menunggu keputusan. Selesaikan pendaftaran sebelum mengubah role.']);
            }
            if (array_key_exists('name', $data)) {
                $user->name = $data['name'];
            }
            if (array_key_exists('email', $data)) {
                $user->email = $data['email'];
            }
            if ($user->role === 'staff' && $data['role'] !== 'staff') {
                $user->staffPrograms()->detach();
            }
            $user->role = $data['role'];
            $user->save();
        });

        return redirect()->route('admin.kelola-user')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'role' => 'required|in:admin,staff',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->role = $data['role'];
            $user->save();

            return $user;
        });

        return redirect()->route('admin.kelola-user')->with('success', 'Akun '.($user->role === 'admin' ? 'Admin' : 'Staf').' berhasil dibuat.');
    }

    public function destroy(User $user)
    {
        if ($user->role === 'super_admin') {
            throw \Illuminate\Validation\ValidationException::withMessages(['user' => 'Akun Super Admin dilindungi dan tidak dapat dihapus dari halaman ini.']);
        }
        if ($user->role === 'tenant' || $user->id === request()->user()->id || $user->tenant()->exists()
            || \App\Models\FormPendaftaran::where('user_id', $user->id)->exists()
            || \App\Models\InkubisDocument::where('user_id', $user->id)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['user' => 'Akun yang sedang digunakan atau masih terkait data program tidak dapat dihapus.']);
        }
        $user->delete();

        return redirect()->route('admin.kelola-user')->with('success', 'Pengguna berhasil dihapus.');
    }
}
