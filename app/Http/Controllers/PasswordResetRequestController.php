<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            'cf-turnstile-response' => Rule::when(Turnstile::isEnabled(), ['required', new Turnstile()]),
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        $genericStatus = 'Jika alamat email terdaftar di sistem kami, pengajuan ubah password akan diteruskan ke Admin untuk penerbitan link unik.';

        if (! $user) {
            return back()->with('status', $genericStatus);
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

        return back()->with('status', $genericStatus);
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
            'cf-turnstile-response' => Rule::when(Turnstile::isEnabled(), ['required', new Turnstile()]),
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
        ]);

        $user = $resetRequest->user;

        DB::transaction(function () use ($user, $resetRequest, $validated): void {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            $resetRequest->update([
                'status' => 'COMPLETED',
                'completed_at' => now(),
            ]);

            ActivityLog::record(
                'Ubah Password',
                "Password akun {$user->name} ({$user->email}) berhasil diubah melalui link persetujuan admin.",
                $user
            );
        });

        return redirect('/behindpelita/login')
            ->with('password_reset_success', 'Password berhasil diubah! Silakan login dengan password baru Anda.');
    }
}
