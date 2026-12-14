@extends('layouts.app')

@section('title', 'Jadwal Belajar Hari Ini - Pelita Ilmu Bimbel')

@section('content')
    <section class="bg-[#193836] text-white py-10 lg:py-12 border-b-2 border-black">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
            <p class="text-highlight text-xs sm:text-sm font-headline font-black uppercase tracking-widest mb-2">
                Agenda Bimbingan Belajar
            </p>
            <h1 class="text-3xl sm:text-4xl font-headline font-extrabold text-white tracking-tight">
                Jadwal Sesi Hari Ini
            </h1>
            <p class="text-stone-200 text-xs sm:text-sm mt-2 font-body">
                {{ $today->translatedFormat('l, d F Y') }} (Waktu Indonesia Barat)
            </p>
        </div>
    </section>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 pb-20">
        @if ($sessions->isEmpty())
            <div class="bg-white border-2 border-black rounded-2xl p-10 text-center shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]">
                <p class="font-headline text-lg font-extrabold text-[#193836]">Belum Ada Sesi Terjadwal Hari Ini</p>
                <p class="font-body text-sm text-stone-600 mt-1">
                    Silakan cek kembali nanti atau hubungi admin Pelita Ilmu untuk informasi jadwal kelompok belajar.
                </p>
                <a href="{{ route('home') }}" class="mt-6 inline-flex items-center justify-center px-6 py-3 rounded-xl bg-primary text-white font-headline font-bold text-xs uppercase tracking-wider border-2 border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)] hover:bg-primary-dark transition-colors">
                    Kembali ke Beranda
                </a>
            </div>
        @else
            <div class="relative space-y-5">
                @foreach ($sessions as $sesi)
                    @php
                        $mulai = $sesi->effective_jam_mulai ? substr((string) $sesi->effective_jam_mulai, 0, 5) : '00:00';
                        $selesai = $sesi->effective_jam_selesai ? substr((string) $sesi->effective_jam_selesai, 0, 5) : '00:00';
                        $namaKelompok = $sesi->kelompok?->nama_kelompok ?? 'Kelompok Belajar';
                        $namaMapel = $sesi->kelompok?->mapel?->nama_mapel ?? 'Bimbingan Belajar';
                        $ruang = $sesi->ruang_kelas ?: 'Belum ditentukan';
                        $materi = $sesi->materi_pembahasan ?: 'Materi pertemuan terjadwal';
                        $tentorName = $sesi->tentor?->name ?? 'Tim Pengajar Pelita Ilmu';

                        $startAt = \Illuminate\Support\Carbon::parse($today->toDateString() . ' ' . ($sesi->effective_jam_mulai ?? '00:00:00'), 'Asia/Jakarta');
                        $endAt = \Illuminate\Support\Carbon::parse($today->toDateString() . ' ' . ($sesi->effective_jam_selesai ?? '23:59:59'), 'Asia/Jakarta');
                        $isLive = $sesi->status_sesi === 'TERJADWAL' && $today->between($startAt, $endAt);
                        $statusLabel = match (true) {
                            $sesi->status_sesi === 'BATAL' => 'Dibatalkan',
                            $sesi->status_sesi === 'SELESAI' => 'Selesai',
                            $isLive => 'Sedang Berlangsung',
                            default => 'Terjadwal',
                        };
                        $statusDotColor = match (true) {
                            $sesi->status_sesi === 'BATAL' => '#dc2626',
                            $sesi->status_sesi === 'SELESAI' => '#64748b',
                            $isLive => '#16a34a',
                            default => '#009688',
                        };
                    @endphp

                    <div class="flex flex-col sm:flex-row items-stretch gap-3 sm:gap-5">
                        <!-- Kolom Jam Kiri (Timeline Style) -->
                        <div class="sm:w-32 shrink-0 flex sm:flex-col items-baseline sm:items-end justify-between sm:justify-start pt-1 sm:text-right">
                            <span class="font-headline text-base font-extrabold text-[#193836]">{{ $mulai }} WIB</span>
                            <span class="font-body text-xs text-stone-500">s.d. {{ $selesai }} WIB</span>
                        </div>

                        <!-- Garis & Titik Timeline (Desktop) -->
                        <div class="hidden sm:flex flex-col items-center pt-2">
                            <span class="w-3 h-3 rounded-full border-2 border-black shrink-0" style="background-color: {{ $statusDotColor }};"></span>
                            @if (! $loop->last)
                                <span class="w-0.5 flex-1 bg-stone-300 mt-1"></span>
                            @endif
                        </div>

                        <!-- Kartu Sesi Bersih (Tanpa Nested Box / Pill Translucent / Dash) -->
                        <article class="flex-1 bg-white border-2 border-black rounded-2xl p-5 shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]">
                            <div class="flex flex-wrap items-start justify-between gap-2 pb-3 border-b border-stone-200">
                                <div>
                                    <h2 class="font-headline text-lg font-extrabold text-[#193836] leading-snug">
                                        {{ $namaKelompok }}
                                    </h2>
                                    <p class="font-subtitle text-xs font-bold text-primary mt-0.5">
                                        {{ $namaMapel }}
                                    </p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-xs font-headline font-bold" style="color: {{ $statusDotColor }};">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background-color: {{ $statusDotColor }};"></span>
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 text-xs font-body text-stone-700">
                                <div>
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-stone-400">Ruang Kelas</span>
                                    <span class="font-semibold text-void">{{ $ruang }}</span>
                                </div>
                                <div>
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-stone-400">Materi Pembahasan</span>
                                    <span class="font-semibold text-void">{{ $materi }}</span>
                                </div>
                                <div>
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-stone-400">Pengajar</span>
                                    <span class="font-semibold text-void">{{ $tentorName }}</span>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </main>
@endsection
