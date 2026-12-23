<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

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

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
        ]);

        $user->update($validated);

        return back()->with('success', 'Data akun berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user)
    {
        if ($user->role === 'super_admin') {
            throw ValidationException::withMessages([
                'password' => 'Password Super Admin hanya dapat diubah sendiri melalui menu Profil.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('success', 'Password akun berhasil diatur ulang.');
    }

    public function destroy(User $user)
    {
        if ($user->role === 'super_admin') {
            throw ValidationException::withMessages(['user' => 'Akun Super Admin dilindungi dan tidak dapat dihapus dari halaman ini.']);
        }
        if ($user->role === 'tenant' || $user->id === request()->user()->id || $user->tenant()->exists()
            || \App\Models\FormPendaftaran::where('user_id', $user->id)->exists()
            || \App\Models\InkubisDocument::where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['user' => 'Akun yang sedang digunakan atau masih terkait data program tidak dapat dihapus.']);
        }
        $user->delete();

        return redirect()->route('admin.kelola-user')->with('success', 'Pengguna berhasil dihapus.');
    }
}
