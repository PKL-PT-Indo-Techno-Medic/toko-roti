<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class KasirController extends Controller
{
    public function index(Request $request)
    {
        $kasirs = User::where('role', 'kasir')->latest()->get();
        $editItem = $request->filled('edit')
            ? User::where('role', 'kasir')->find($request->edit)
            : null;

        return view('admin.kasir.index', compact('kasirs', 'editItem'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['required', 'boolean'],
        ], ['password.min' => 'Kata sandi minimal 8 karakter.']);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'kasir',
            'is_active' => $data['is_active'],
        ]);

        return redirect()->route('admin.kasir.index')->with('success', 'Akun Kasir berhasil dibuat.');
    }

    public function update(Request $request, User $kasir)
    {
        abort_unless($kasir->role === 'kasir', 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($kasir->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['required', 'boolean'],
        ]);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => $data['is_active'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $kasir->update($payload);

        return redirect()->route('admin.kasir.index')->with('success', 'Akun Kasir berhasil diperbarui.');
    }

    public function toggle(User $kasir)
    {
        abort_unless($kasir->role === 'kasir', 403);
        $kasir->update(['is_active' => ! $kasir->is_active]);

        return redirect()->route('admin.kasir.index')->with('success', 'Status aktif akun Kasir berhasil diubah.');
    }
}
