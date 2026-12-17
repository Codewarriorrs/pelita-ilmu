<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Ubah Password — Bimbel Pelita Ilmu</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 flex flex-col justify-center items-center px-4 py-12 font-sans antialiased">
    <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200 shadow-lg p-8 space-y-6">
        <div class="flex flex-col items-center text-center space-y-3">
            <img src="{{ asset('images/logo.png') }}" alt="Pelita Ilmu" class="h-20 w-auto object-contain">
            <div>
                <h1 class="text-xl font-bold text-stone-900">Ajukan Ubah Password</h1>
                <p class="text-xs text-stone-500 mt-1">
                    Masukkan email akun Tentor / Admin Anda. Pengajuan akan diteruskan ke Admin untuk menerbitkan link ubah password.
                </p>
            </div>
        </div>

        @if(session('status'))
            <div class="rounded-xl border border-teal-300 bg-teal-50 p-4 text-xs font-medium text-teal-900 leading-relaxed">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-xs font-medium text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.request-change.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold text-stone-700 mb-1.5">
                    Alamat Email Akun <span class="text-rose-600">*</span>
                </label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       placeholder="contoh: tentor@pelitailmu.id"
                       class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20">
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-[#009688] hover:bg-[#00796B] text-white font-semibold text-sm py-2.5 px-4 shadow-sm transition-colors">
                Kirim Pengajuan ke Admin
            </button>
        </form>

        <div class="pt-2 border-t border-stone-100 text-center">
            <a href="{{ url('/behindpelita/login') }}" class="text-xs font-semibold text-[#009688] hover:underline">
                ← Kembali ke Halaman Login
            </a>
        </div>
    </div>
</body>
</html>
