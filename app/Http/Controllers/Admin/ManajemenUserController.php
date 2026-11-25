<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class ManajemenUserController extends Controller
{
    public function index()
    {
        $users = User::with(['tenant'])
            ->select('id', 'name', 'email', 'role')
            ->get();

        return inertia('Admin/Users', [
            'users' => $users,
        ]);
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
