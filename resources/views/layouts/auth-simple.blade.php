<!DOCTYPE html>
<html lang="id" class="min-h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pelita Ilmu Bimbel')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bimbel-removebg.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-950 antialiased flex flex-col justify-center items-center px-4 py-12" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">
    <main class="w-full max-w-md bg-white px-6 py-12 shadow-sm ring-1 ring-slate-950/5 rounded-xl sm:px-12">
        <header class="flex flex-col items-center text-center">
            <img src="{{ asset('images/logo-bimbel.png') }}" alt="Pelita Ilmu Bimbel" class="h-24 w-auto object-contain mb-4">
            <h1 class="text-2xl font-bold tracking-tight text-slate-950">
                @yield('heading')
            </h1>
            @hasSection('subheading')
                <p class="mt-2 text-sm text-slate-500 leading-relaxed">
                    @yield('subheading')
                </p>
            @endif
        </header>

        <div class="mt-6 space-y-6">
            @yield('content')
        </div>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center">
            <a href="{{ url('/behindpelita/login') }}" class="text-xs font-semibold text-[#00887a] hover:text-[#006558] hover:underline">
                ← Kembali ke Halaman Login
            </a>
        </div>
    </main>
    @stack('scripts')
</body>
</html>
