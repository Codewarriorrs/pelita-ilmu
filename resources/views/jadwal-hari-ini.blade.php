@extends('layouts.app')

@section('title', 'Jadwal Belajar Hari Ini - Pelita Ilmu Bimbel')

@section('content')
    @php
        $totalCount = $sessions->count();
        $liveCount = 0;
        $upcomingCount = 0;
        $doneCount = 0;
        $cancelledCount = 0;

        $preparedSessions = $sessions->map(function ($sesi) use ($today, &$liveCount, &$upcomingCount, &$doneCount, &$cancelledCount) {
            $mulai = $sesi->effective_jam_mulai ? substr((string) $sesi->effective_jam_mulai, 0, 5) : '00:00';
            $selesai = $sesi->effective_jam_selesai ? substr((string) $sesi->effective_jam_selesai, 0, 5) : '00:00';
            $namaKelompok = $sesi->kelompok?->nama_kelompok ?? 'Kelompok Belajar';
            $namaMapel = $sesi->kelompok?->mapel?->nama_mapel ?? 'Bimbingan Belajar';
            $jenjang = $sesi->kelompok?->jenjang;
            $tingkat = $sesi->kelompok?->tingkat_kelas;
            $ruang = $sesi->ruang_kelas ?: 'Belum ditentukan';
            $materi = $sesi->materi_pembahasan ?: 'Materi pertemuan terjadwal';
            $tentorName = $sesi->tentor?->name ?? $sesi->kelompok?->tentor?->name ?? 'Tim Pengajar Pelita Ilmu';

            $startAt = \Illuminate\Support\Carbon::parse($today->toDateString() . ' ' . ($sesi->effective_jam_mulai ?? '00:00:00'), 'Asia/Jakarta');
            $endAt = \Illuminate\Support\Carbon::parse($today->toDateString() . ' ' . ($sesi->effective_jam_selesai ?? '23:59:59'), 'Asia/Jakarta');
            $isLive = $sesi->status_sesi === 'TERJADWAL' && $today->between($startAt, $endAt);

            $statusKey = match (true) {
                $sesi->status_sesi === 'BATAL' => 'batal',
                $sesi->status_sesi === 'SELESAI' => 'selesai',
                $isLive => 'berlangsung',
                default => 'terjadwal',
            };

            match ($statusKey) {
                'berlangsung' => $liveCount++,
                'terjadwal' => $upcomingCount++,
                'selesai' => $doneCount++,
                'batal' => $cancelledCount++,
            };

            $statusLabel = match ($statusKey) {
                'batal' => 'Dibatalkan',
                'selesai' => 'Selesai',
                'berlangsung' => 'Sedang Berlangsung',
                default => 'Terjadwal',
            };

            $statusColors = match ($statusKey) {
                'batal' => ['dot' => '#dc2626', 'text' => 'text-red-700', 'bg' => 'bg-red-50 border-red-300'],
                'selesai' => ['dot' => '#64748b', 'text' => 'text-slate-600', 'bg' => 'bg-slate-100 border-slate-300'],
                'berlangsung' => ['dot' => '#16a34a', 'text' => 'text-emerald-800', 'bg' => 'bg-emerald-50 border-emerald-400'],
                default => ['dot' => '#009688', 'text' => 'text-[#00695C]', 'bg' => 'bg-teal-50 border-teal-300'],
            };

            $searchBlob = mb_strtolower(implode(' ', array_filter([
                $namaKelompok,
                $namaMapel,
                $jenjang,
                $tingkat,
                $ruang,
                $materi,
                $tentorName,
                $mulai,
            ])));

            return (object) [
                'mulai' => $mulai,
                'selesai' => $selesai,
                'namaKelompok' => $namaKelompok,
                'namaMapel' => $namaMapel,
                'jenjang' => $jenjang,
                'tingkat' => $tingkat,
                'ruang' => $ruang,
                'materi' => $materi,
                'tentorName' => $tentorName,
                'isLive' => $isLive,
                'statusKey' => $statusKey,
                'statusLabel' => $statusLabel,
                'statusColors' => $statusColors,
                'searchBlob' => $searchBlob,
            ];
        });
    @endphp

    <section class="bg-[#193836] text-white pt-10 pb-14 lg:pt-12 lg:pb-16 border-b-2 border-black overflow-x-clip">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-4xl lg:text-[2.5rem] font-headline font-extrabold text-white tracking-tight leading-tight break-words">
                    Jadwal Sesi Hari Ini
                </h1>
                <p class="text-stone-200 text-sm sm:text-base mt-2 font-body">
                    {{ $today->translatedFormat('l, d F Y') }}
                </p>
            </div>

            <div class="inline-flex items-center gap-2 text-sm sm:text-base font-body text-stone-200 self-start sm:self-auto">
                <svg class="w-4 h-4 text-highlight shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Semarang,</span>
                <span id="wib-clock" class="font-headline font-bold text-white tabular-nums">{{ $today->format('H:i') }} WIB</span>
            </div>
        </div>
    </section>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 -mt-7 relative z-20 pb-24 overflow-x-clip">
        @if ($preparedSessions->isEmpty())
            <div class="bg-white border-2 border-black rounded-2xl p-8 sm:p-12 text-center shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-canvas border-2 border-black flex items-center justify-center text-[#193836] mb-4">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h2 class="font-headline text-xl sm:text-2xl font-extrabold text-[#193836]">
                    Belum Ada Sesi Terjadwal Hari Ini
                </h2>
                <p class="font-body text-sm text-stone-600 mt-2 max-w-md mx-auto">
                    Tidak ada agenda kelompok belajar untuk tanggal {{ $today->translatedFormat('d F Y') }}. Silakan hubungi admin Pelita Ilmu untuk konfirmasi jadwal kelompok Anda.
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('home') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-primary text-white font-headline font-bold text-xs uppercase tracking-wider border-2 border-black shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] hover:bg-primary-dark active:translate-y-0.5 transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Kembali ke Beranda
                    </a>
                    <a href="{{ route('pendaftaran') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-highlight text-void font-headline font-bold text-xs uppercase tracking-wider border-2 border-black shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] hover:bg-highlight-dark active:translate-y-0.5 transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black">
                        Daftar Siswa Baru
                    </a>
                </div>
            </div>
        @else
            <!-- Bar Filter & Pencarian -->
            <div class="bg-white border-2 border-black rounded-2xl p-4 sm:p-5 shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] mb-8 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status sesi">
                        <button type="button" data-filter="all" aria-pressed="true" class="schedule-filter-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-headline font-bold border-2 border-black bg-[#193836] text-highlight transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Semua <span class="ml-1 tabular-nums opacity-90">({{ $totalCount }})</span>
                        </button>
                        <button type="button" data-filter="berlangsung" aria-pressed="false" class="schedule-filter-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-headline font-bold border-2 border-black bg-stone-100 text-void hover:bg-stone-200 transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Berlangsung <span class="ml-1 tabular-nums opacity-80">({{ $liveCount }})</span>
                        </button>
                        <button type="button" data-filter="terjadwal" aria-pressed="false" class="schedule-filter-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-headline font-bold border-2 border-black bg-stone-100 text-void hover:bg-stone-200 transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Terjadwal <span class="ml-1 tabular-nums opacity-80">({{ $upcomingCount }})</span>
                        </button>
                        <button type="button" data-filter="selesai" aria-pressed="false" class="schedule-filter-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-headline font-bold border-2 border-black bg-stone-100 text-void hover:bg-stone-200 transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Selesai <span class="ml-1 tabular-nums opacity-80">({{ $doneCount }})</span>
                        </button>
                    </div>

                    <div class="relative w-full lg:w-72">
                        <label for="schedule-search" class="sr-only">Cari jadwal kelompok, mapel, pengajar, atau ruangan</label>
                        <svg class="w-4 h-4 text-stone-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            id="schedule-search"
                            type="search"
                            placeholder="Cari kelompok, mapel, ruang..."
                            class="w-full pl-10 pr-4 py-2 rounded-xl border-2 border-black bg-canvas text-sm text-void placeholder:text-stone-500 font-body focus:bg-white focus:border-primary focus:outline-none transition-colors"
                        >
                    </div>
                </div>
            </div>

            <!-- Timeline Daftar Sesi -->
            <div id="schedule-list" class="relative space-y-5">
                @foreach ($preparedSessions as $sesi)
                    <div
                        class="schedule-item flex flex-col sm:flex-row items-stretch gap-3 sm:gap-5"
                        data-status="{{ $sesi->statusKey }}"
                        data-search="{{ $sesi->searchBlob }}"
                    >
                        <!-- Kolom Jam (Kiri) -->
                        <div class="sm:w-32 shrink-0 flex sm:flex-col items-baseline sm:items-end justify-between sm:justify-start pt-1 sm:text-right">
                            <span class="font-headline text-lg font-extrabold text-[#193836] tabular-nums">{{ $sesi->mulai }} WIB</span>
                            <span class="font-body text-xs text-stone-600 tabular-nums">s.d. {{ $sesi->selesai }} WIB</span>
                        </div>

                        <!-- Garis & Titik Timeline (Desktop) -->
                        <div class="hidden sm:flex flex-col items-center pt-2.5" aria-hidden="true">
                            <span class="relative flex items-center justify-center w-3.5 h-3.5 rounded-full border-2 border-black shrink-0" style="background-color: {{ $sesi->statusColors['dot'] }};">
                                @if ($sesi->isLive)
                                    <span class="absolute -inset-1.5 rounded-full border-2 border-emerald-500 animate-ping opacity-75"></span>
                                @endif
                            </span>
                            @if (! $loop->last)
                                <span class="w-0.5 flex-1 bg-stone-300 mt-1.5"></span>
                            @endif
                        </div>

                        <!-- Kartu Sesi -->
                        <article class="flex-1 min-w-0 w-full bg-white border-2 border-black rounded-2xl p-4 sm:p-5 shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] transition-transform duration-200 hover:-translate-y-0.5 {{ $sesi->isLive ? 'ring-2 ring-emerald-500/35' : '' }}">
                            <div class="flex flex-wrap items-start justify-between gap-3 pb-3.5 border-b border-stone-200">
                                <div class="min-w-0 flex-1">
                                    <h2 class="font-headline text-base sm:text-xl font-extrabold text-[#193836] leading-snug break-words">
                                        {{ $sesi->namaKelompok }}
                                    </h2>
                                    <p class="font-subtitle text-xs sm:text-sm font-bold text-[#00695C] mt-0.5 break-words">
                                        {{ $sesi->namaMapel }}
                                        @if ($sesi->jenjang || $sesi->tingkat)
                                            <span class="text-stone-400 font-normal mx-1">·</span>
                                            <span class="text-stone-600 font-semibold">{{ trim(($sesi->jenjang ?? '') . ' ' . ($sesi->tingkat ?? '')) }}</span>
                                        @endif
                                    </p>
                                </div>

                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-headline font-bold shrink-0 whitespace-nowrap {{ $sesi->statusColors['bg'] }} {{ $sesi->statusColors['text'] }}">
                                    <span class="w-2 h-2 rounded-full inline-block {{ $sesi->isLive ? 'animate-pulse' : '' }}" style="background-color: {{ $sesi->statusColors['dot'] }};"></span>
                                    {{ $sesi->statusLabel }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3.5 text-xs sm:text-sm font-body text-stone-700">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <svg class="w-4 h-4 text-[#009688] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    <div class="min-w-0">
                                        <span class="block text-[11px] font-subtitle font-bold uppercase tracking-wider text-stone-500">Ruang Kelas</span>
                                        <span class="font-semibold text-void break-words">{{ $sesi->ruang }}</span>
                                    </div>
                                </div>

                                <div class="flex items-start gap-2.5 min-w-0">
                                    <svg class="w-4 h-4 text-[#009688] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <div class="min-w-0">
                                        <span class="block text-[11px] font-subtitle font-bold uppercase tracking-wider text-stone-500">Materi Pembahasan</span>
                                        <span class="font-semibold text-void break-words">{{ $sesi->materi }}</span>
                                    </div>
                                </div>

                                <div class="flex items-start gap-2.5 min-w-0">
                                    <svg class="w-4 h-4 text-[#009688] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <span class="block text-[11px] font-subtitle font-bold uppercase tracking-wider text-stone-500">Pengajar</span>
                                        <span class="font-semibold text-void break-words">{{ $sesi->tentorName }}</span>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            <!-- Empty Filter State -->
            <div id="schedule-empty-filter" class="hidden bg-white border-2 border-black rounded-2xl p-8 text-center shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]">
                <p class="font-headline text-lg font-extrabold text-[#193836]">Tidak Ada Sesi yang Cocok</p>
                <p class="font-body text-sm text-stone-600 mt-1">Ubah kata kunci pencarian atau pilih filter status lainnya.</p>
                <button type="button" id="reset-schedule-filter" class="mt-4 inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-highlight text-void font-headline font-bold text-xs uppercase tracking-wider border-2 border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)] hover:bg-highlight-dark cursor-pointer">
                    Tampilkan Semua Sesi
                </button>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const clockEl = document.getElementById('wib-clock');
        if (clockEl) {
            const updateWibClock = () => {
                try {
                    const formatted = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                    }).format(new Date()).replace('.', ':');
                    clockEl.textContent = formatted + ' WIB';
                } catch (e) {}
            };
            setInterval(updateWibClock, 30000);
        }

        const items = Array.from(document.querySelectorAll('.schedule-item'));
        const filterBtns = Array.from(document.querySelectorAll('.schedule-filter-btn'));
        const searchInput = document.getElementById('schedule-search');
        const emptyState = document.getElementById('schedule-empty-filter');
        const resetBtn = document.getElementById('reset-schedule-filter');

        if (!items.length) return;

        let activeStatus = 'all';

        const applyFilters = () => {
            const query = (searchInput?.value || '').trim().toLowerCase();
            let visibleCount = 0;

            items.forEach((item) => {
                const statusMatch = activeStatus === 'all' || item.dataset.status === activeStatus;
                const searchMatch = !query || (item.dataset.search || '').includes(query);
                const show = statusMatch && searchMatch;
                item.classList.toggle('hidden', !show);
                if (show) visibleCount++;
            });

            if (emptyState) {
                emptyState.classList.toggle('hidden', visibleCount > 0);
            }
        };

        filterBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeStatus = btn.dataset.filter || 'all';
                filterBtns.forEach((b) => {
                    const isActive = b === btn;
                    b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    b.classList.toggle('bg-[#193836]', isActive);
                    b.classList.toggle('text-highlight', isActive);
                    b.classList.toggle('bg-stone-100', !isActive);
                    b.classList.toggle('text-void', !isActive);
                });
                applyFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                const allBtn = filterBtns.find((b) => b.dataset.filter === 'all');
                if (allBtn) allBtn.click();
                else applyFilters();
            });
        }
    })();
</script>
@endpush
