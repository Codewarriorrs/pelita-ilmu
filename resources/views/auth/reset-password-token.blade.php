<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru — Bimbel Pelita Ilmu</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 flex flex-col justify-center items-center px-4 py-12 font-sans antialiased">
    <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200 shadow-lg p-8 space-y-6">
        <div class="flex flex-col items-center text-center space-y-3">
            <img src="{{ asset('images/logo.png') }}" alt="Pelita Ilmu" class="h-20 w-auto object-contain">
            <div>
                <h1 class="text-xl font-bold text-stone-900">Atur Password Baru</h1>
                @if($isValid && $resetRequest?->user)
                    <p class="text-xs text-stone-500 mt-1">
                        Akun: <strong>{{ $resetRequest->user->name }}</strong> ({{ $resetRequest->user->email }})
                    </p>
                @endif
            </div>
        </div>

        @if(! $isValid)
            <div class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-xs font-medium text-rose-800 leading-relaxed">
                Link ubah password ini tidak valid, sudah digunakan, atau telah kedaluwarsa. Silakan ajukan permohonan baru melalui halaman Ajukan Ubah Password.
            </div>
            <div class="text-center">
                <a href="{{ route('password.request-change') }}" class="inline-block rounded-lg bg-[#009688] text-white text-xs font-semibold px-4 py-2.5">
                    Ajukan Ulang Ubah Password
                </a>
            </div>
        @else
            @if($errors->any())
                <div class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-xs font-medium text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.reset-token.submit', ['token' => $token]) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="password" class="block text-xs font-semibold text-stone-700 mb-1.5">
                        Password Baru (min. 8 karakter) <span class="text-rose-600">*</span>
                    </label>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           minlength="8"
                           autofocus
                           class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-stone-700 mb-1.5">
                        Konfirmasi Password Baru <span class="text-rose-600">*</span>
                    </label>
                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           required
                           minlength="8"
                           class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20">
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-[#009688] hover:bg-[#00796B] text-white font-semibold text-sm py-2.5 px-4 shadow-sm transition-colors">
                    Simpan Password Baru
                </button>
            </form>
        @endif

        <div class="pt-2 border-t border-stone-100 text-center">
            <a href="{{ url('/behindpelita/login') }}" class="text-xs font-semibold text-[#009688] hover:underline">
                ← Kembali ke Halaman Login
            </a>
        </div>
    </div>
</body>
</html>
