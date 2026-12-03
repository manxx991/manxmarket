<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Form ganti password untuk akun yang sedang login.
     * Berbeda dari owner reset, di sini pengguna wajib membuktikan
     * kepemilikan akun dengan mengetik password lamanya.
     */
    public function edit()
    {
        return view('password.edit');
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru tidak boleh sama dengan password saat ini.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.letters' => 'Password baru harus mengandung huruf.',
            'password.numbers' => 'Password baru harus mengandung angka.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai.'])
                ->withInput($request->only('current_password'));
        }

        $user->forceFill(['password' => Hash::make($validated['password'])])->save();

        // Sesi lama memakai ID yang sama dengan kredensial lama; regenerasi
        // agar cookie sesi yang dipegang tidak melanjutkan sesi lama.
        $request->session()->regenerate();

        return redirect()
            ->route('password.edit')
            ->with('success', 'Password berhasil diperbarui. Password lama tidak berlaku lagi.');
    }
}
