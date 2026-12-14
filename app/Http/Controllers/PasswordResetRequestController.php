<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordResetRequestController extends Controller
{
    public function showRequestForm(): View
    {
        return view('auth.request-password-reset');
    }

    public function submitRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Akun dengan email tersebut tidak ditemukan. Pastikan email sesuai dengan akun yang terdaftar.']);
        }

        $existingPending = PasswordResetRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'PENDING')
            ->first();

        if (! $existingPending) {
            $resetReq = PasswordResetRequest::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'status' => 'PENDING',
            ]);

            ActivityLog::record(
                'Ajukan Ubah Password',
                "User {$user->name} ({$user->email}) mengajukan permohonan ubah password.",
                $resetReq
            );
        }

        return back()->with('status', 'Pengajuan ubah password berhasil dikirim ke Admin. Silakan hubungi Admin untuk mendapatkan link unik perubahan password Anda.');
    }

    public function showResetForm(string $token): View
    {
        $resetRequest = PasswordResetRequest::query()
            ->with('user')
            ->where('token', $token)
            ->first();

        $isValid = $resetRequest && $resetRequest->isTokenValid() && $resetRequest->user;

        return view('auth.reset-password-token', [
            'token' => $token,
            'resetRequest' => $resetRequest,
            'isValid' => $isValid,
        ]);
    }

    public function submitReset(Request $request, string $token): RedirectResponse
    {
        $resetRequest = PasswordResetRequest::query()
            ->with('user')
            ->where('token', $token)
            ->first();

        if (! $resetRequest || ! $resetRequest->isTokenValid() || ! $resetRequest->user) {
            return back()->withErrors(['token' => 'Link ubah password sudah kedaluwarsa atau tidak valid. Silakan ajukan ulang ke Admin.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = $resetRequest->user;
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $resetRequest->update([
            'status' => 'COMPLETED',
            'completed_at' => now(),
        ]);

        ActivityLog::record(
            'Ubah Password',
            "Password akun {$user->name} ({$user->email}) berhasil diubah melalui link persetujuan admin.",
            $user
        );

        return redirect('/behindpelita/login')
            ->with('password_reset_success', 'Password berhasil diubah! Silakan login dengan password baru Anda.');
    }
}
