<x-filament-panels::page>
    @php
        $data = $this->getMatrixData();
        $bulanNamaArray = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $safeBulan = $data['bulan'];
        $safeTahun = $data['tahun'];
        $siswas = $data['siswas'];
        $totalSiswaCount = method_exists($siswas, 'total') ? $siswas->total() : count($siswas);
        $rowStartNumber = method_exists($siswas, 'firstItem') ? max(0, ($siswas->firstItem() ?? 1) - 1) : 0;
        $totalMapelCount = count($data['mapelList']);
        $totalSessionCols = collect($data['sessionsByMapel'])->sum(fn (array $sessions): int => count($sessions));
        $totalCols = 3 + $totalSessionCols + 4;
    @endphp

    <style>
        .rp-container {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            width: 100%;
        }
        .rp-container svg {
            flex-shrink: 0;
            display: inline-block;
            vertical-align: middle;
        }
        .rp-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
        }
        .rp-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .rp-title-group h2 {
            font-size: 1.125rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
            line-height: 1.3;
        }
        .rp-title-group p {
            font-size: 0.8125rem;
            color: #6b7280;
            margin: 0.25rem 0 0 0;
        }
        .rp-btn-export {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #10b981;
            color: #ffffff;
            font-size: 0.8125rem;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            border: 1px solid #059669;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .rp-btn-export:hover {
            background: #059669;
        }
        .rp-filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 0.75rem;
            align-items: flex-end;
            padding-top: 1rem;
            border-top: 1px solid #f3f4f6;
        }
        .rp-form-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .rp-form-group label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b5563;
        }
        .rp-input, .rp-select {
            width: 100%;
            height: 2.35rem;
            padding: 0.375rem 0.75rem;
            font-size: 0.8125rem;
            color: #1f2937;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .rp-input:focus, .rp-select:focus {
            border-color: #0f766e;
            box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.15);
        }
        .rp-empty-schedule-banner {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.75rem 1rem;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 0.65rem;
            color: #92400e;
            font-size: 0.8125rem;
            font-weight: 500;
        }
        .rp-container {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            box-sizing: border-box;
        }
        .rp-table-wrapper {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 100%;
            overflow: auto;
            -webkit-overflow-scrolling: touch;
            max-height: 68vh;
            isolation: isolate !important;
        }
        .rp-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.775rem;
            color: #1f2937;
            text-align: center;
        }
        .rp-table th, .rp-table td {
            border-right: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
            padding: 0.45rem 0.35rem;
            vertical-align: middle;
            box-sizing: border-box;
        }
        .rp-table thead tr:first-child th {
            border-top: none;
        }
        .rp-th-sticky {
            position: sticky;
            top: 0;
            z-index: 8;
            background: #f9fafb;
            color: #374151;
            font-weight: 700;
            font-size: 0.725rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .rp-th-sub {
            position: sticky;
            top: 33px;
            z-index: 7;
            background: #f3f4f6;
            color: #4b5563;
            font-weight: 600;
            font-size: 0.7rem;
        }
        .rp-col-no {
            position: sticky;
            left: 0;
            z-index: 5;
            width: 42px;
            min-width: 42px;
            max-width: 42px;
            background: #ffffff;
            font-weight: 600;
            color: #6b7280;
        }
        .rp-col-nama {
            position: sticky;
            left: 42px;
            z-index: 5;
            min-width: 180px;
            max-width: 220px;
            text-align: left !important;
            padding-left: 0.75rem !important;
            padding-right: 0.5rem !important;
            background: #ffffff;
            font-weight: 600;
            color: #111827;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            box-shadow: 2px 0 4px -2px rgba(0, 0, 0, 0.08);
        }
        .rp-th-col-no {
            position: sticky;
            top: 0;
            left: 0;
            z-index: 12;
            width: 42px;
            min-width: 42px;
            max-width: 42px;
            background: #f9fafb;
            color: #374151;
        }
        .rp-th-col-nama {
            position: sticky;
            top: 0;
            left: 42px;
            z-index: 12;
            min-width: 180px;
            max-width: 220px;
            text-align: left !important;
            padding-left: 0.75rem !important;
            background: #f9fafb;
            color: #374151;
            box-shadow: 2px 0 4px -2px rgba(0, 0, 0, 0.08);
        }
        .rp-col-kelas {
            min-width: 100px;
            color: #4b5563;
            font-size: 0.775rem;
            white-space: nowrap;
            text-align: center;
        }
        .rp-th-mapel {
            background: #f9fafb;
            color: #1f2937;
            font-weight: 700;
            font-size: 0.725rem;
            border-right: 2px solid #cbd5e1;
        }
        .rp-th-rekap {
            background: #f9fafb;
            color: #1f2937;
            font-weight: 700;
            font-size: 0.725rem;
            border-left: 2px solid #cbd5e1;
        }
        .rp-row:nth-child(even) td {
            background-color: #fafafa;
        }
        .rp-row:nth-child(even) .rp-col-no,
        .rp-row:nth-child(even) .rp-col-nama {
            background-color: #fafafa;
        }
        .rp-row:hover td {
            background-color: #f3f4f6;
        }
        .rp-row:hover .rp-col-no,
        .rp-row:hover .rp-col-nama {
            background-color: #f3f4f6;
        }
        .rp-status-hadir {
            display: inline-block;
            color: #15803d;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 0.25rem;
            padding: 0.1rem 0.35rem;
            font-size: 0.675rem;
            font-weight: 700;
        }
        .rp-status-izin {
            display: inline-block;
            color: #1d4ed8;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 0.25rem;
            padding: 0.1rem 0.35rem;
            font-size: 0.675rem;
            font-weight: 700;
        }
        .rp-status-sakit {
            display: inline-block;
            color: #b45309;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 0.25rem;
            padding: 0.1rem 0.35rem;
            font-size: 0.675rem;
            font-weight: 700;
        }
        .rp-status-alpa {
            display: inline-block;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 0.25rem;
            padding: 0.1rem 0.35rem;
            font-size: 0.675rem;
            font-weight: 700;
        }
        .rp-status-none {
            color: #9ca3af;
            font-size: 0.75rem;
        }
        .rp-total-h { color: #15803d; font-weight: 700; background: #f0fdf4; }
        .rp-total-i { color: #1d4ed8; font-weight: 700; background: #eff6ff; }
        .rp-total-s { color: #b45309; font-weight: 700; background: #fffbeb; }
        .rp-total-a { color: #b91c1c; font-weight: 700; background: #fef2f2; }
        .rp-pagination-container {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            padding: 0.75rem 1.25rem;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .rp-pagination-info {
            font-size: 0.8125rem;
            color: #4b5563;
        }
        .rp-pagination-info strong {
            color: #111827;
        }
        .rp-pagination-nav {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .rp-page-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            height: 2.15rem;
            padding: 0 0.75rem;
            font-size: 0.775rem;
            font-weight: 600;
            color: #374151;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .rp-page-btn:hover:not(:disabled) {
            background: #f9fafb;
            border-color: #9ca3af;
            color: #111827;
        }
        .rp-page-btn-disabled {
            opacity: 0.45;
            cursor: not-allowed !important;
            background: #f3f4f6;
            color: #9ca3af;
        }
        .rp-pagination-numbers {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .rp-num-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.15rem;
            height: 2.15rem;
            padding: 0 0.5rem;
            font-size: 0.775rem;
            font-weight: 600;
            color: #374151;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .rp-num-btn:hover {
            background: #f3f4f6;
            border-color: #9ca3af;
        }
        .rp-num-btn-active {
            background: #0f766e !important;
            border-color: #0f766e !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            box-shadow: 0 1px 2px rgba(15, 118, 110, 0.25);
        }
        .rp-dots {
            padding: 0 0.35rem;
            color: #9ca3af;
            font-size: 0.8125rem;
        }
        @media (max-width: 640px) {
            .rp-card {
                padding: 0.875rem;
            }
            .rp-col-nama,
            .rp-th-col-nama {
                min-width: 120px;
                max-width: 145px;
                padding-left: 0.5rem !important;
                font-size: 0.72rem;
            }
            .rp-pagination-container {
                justify-content: center;
                padding: 0.75rem;
            }
            .rp-pagination-nav {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
    </style>

    <div class="rp-container">

        <div class="rp-card">
            <div class="rp-toolbar">
                <div class="rp-title-group">
                    <h2>Rekap Presensi Bulanan</h2>
                    <p>
                        Periode {{ $bulanNamaArray[$safeBulan] ?? '' }} {{ $safeTahun }} &bull;
                        <strong>{{ $totalSiswaCount }}</strong> Siswa &bull;
                        <strong>{{ $totalMapelCount }}</strong> Mata Pelajaran Aktif ({{ $totalSessionCols }} Sesi)
                    </p>
                </div>

                <div>
                    <a :href="'{{ route('rekap-presensi.export') }}?bulan=' + $wire.bulan + '&tahun=' + $wire.tahun + '&jenjang=' + encodeURIComponent($wire.jenjang || 'ALL') + ($wire.kelompokId ? '&kelompokId=' + $wire.kelompokId : '') + ($wire.searchSiswa ? '&searchSiswa=' + encodeURIComponent($wire.searchSiswa) : '')" class="rp-btn-export" style="text-decoration: none;">
                        <svg style="width: 15px; height: 15px; min-width: 15px; max-width: 15px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Export Excel / CSV</span>
                    </a>
                </div>
            </div>

            <div class="rp-filter-grid">
                <div class="rp-form-group">
                    <label>Cari Siswa</label>
                    <input type="text" wire:model.live.debounce.300ms="searchSiswa" placeholder="Ketik nama siswa..." class="rp-input" />
                </div>

                <div class="rp-form-group">
                    <label>Jenjang</label>
                    <select wire:model.live="jenjang" class="rp-select">
                        @foreach($this->jenjangOptions as $val => $lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rp-form-group" x-data="{
                    open: false,
                    search: '',
                    selectedId: @entangle('kelompokId').live,
                    options: {{ collect($data['allKelompoks'])->map(fn ($k) => ['id' => $k->id, 'name' => $k->nama_kelompok])->toJson() }},
                    get selectedName() {
                        if (!this.selectedId) return 'Semua Kelompok';
                        const opt = this.options.find(o => o.id == this.selectedId);
                        return opt ? opt.name : 'Semua Kelompok';
                    },
                    get filteredOptions() {
                        if (!this.search.trim()) return this.options;
                        return this.options.filter(o => o.name.toLowerCase().includes(this.search.toLowerCase()));
                    }
                }" @click.outside="open = false" style="position: relative;">
                    <label>Kelompok Belajar</label>
                    <button type="button" @click="open = !open" class="rp-select" style="text-align: left; display: flex; align-items: center; justify-content: space-between; cursor: pointer; background: #ffffff;">
                        <span x-text="selectedName" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"></span>
                        <svg style="width: 14px; height: 14px; color: #6b7280; flex-shrink: 0;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" x-cloak style="position: absolute; top: 100%; left: 0; right: 0; z-index: 50; margin-top: 4px; background: #ffffff; border: 1px solid #d1d5db; border-radius: 0.5rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); max-height: 240px; overflow-y: auto; padding: 4px;">
                        <input type="text" x-model="search" placeholder="Cari nama kelompok..." style="width: 100%; padding: 6px 10px; font-size: 0.775rem; border: 1px solid #e5e7eb; border-radius: 0.375rem; margin-bottom: 4px; outline: none;" @click.stop />
                        <div @click="selectedId = null; $wire.set('kelompokId', null); open = false;" style="padding: 6px 10px; font-size: 0.775rem; cursor: pointer; border-radius: 0.25rem;" :style="!selectedId ? 'background: #f0fdfa; font-weight: 600; color: #0f766e;' : 'color: #374151;'">
                            Semua Kelompok
                        </div>
                        <template x-for="opt in filteredOptions" :key="opt.id">
                            <div @click="selectedId = opt.id; $wire.set('kelompokId', opt.id); open = false;" style="padding: 6px 10px; font-size: 0.775rem; cursor: pointer; border-radius: 0.25rem;" :style="selectedId == opt.id ? 'background: #f0fdfa; font-weight: 600; color: #0f766e;' : 'color: #374151;'" x-text="opt.name">
                            </div>
                        </template>
                    </div>
                </div>

                <div class="rp-form-group">
                    <label>Bulan</label>
                    <select wire:model.live="bulan" class="rp-select">
                        @foreach($bulanNamaArray as $num => $nama)
                            <option value="{{ $num }}">{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rp-form-group">
                    <label>Tahun</label>
                    <input type="number" wire:model.live.debounce.400ms="tahun" min="2020" max="2035" class="rp-input" />
                </div>
            </div>
        </div>

        @if($totalMapelCount === 0)
            <div class="rp-empty-schedule-banner">
                <span>Belum ada jadwal sesi aktif pada periode <strong>{{ $bulanNamaArray[$safeBulan] ?? '' }} {{ $safeTahun }}</strong> untuk filter yang dipilih. Kolom pertemuan akan otomatis tampil sesuai jadwal yang tercatat.</span>
            </div>
        @endif

        <div class="rp-table-wrapper">
            <table class="rp-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="rp-th-col-no">#</th>
                        <th rowspan="2" class="rp-th-col-nama">NAMA SISWA</th>
                        <th rowspan="2" class="rp-th-sticky" style="min-width: 90px;">KELAS</th>
                        @foreach($data['mapelList'] as $mId => $m)
                            @php
                                $colspan = max(1, count($data['sessionsByMapel'][$mId] ?? []));
                            @endphp
                            <th colspan="{{ $colspan }}" class="rp-th-sticky rp-th-mapel">
                                {{ strtoupper($m['nama']) }}
                            </th>
                        @endforeach
                        <th colspan="4" class="rp-th-sticky rp-th-rekap">
                            REKAP ({{ strtoupper(substr($bulanNamaArray[$safeBulan] ?? '', 0, 3)) }})
                        </th>
                    </tr>

                    <tr>
                        @foreach($data['mapelList'] as $mId => $m)
                            @php
                                $sessions = $data['sessionsByMapel'][$mId] ?? [];
                                $lastIdx = count($sessions) - 1;
                            @endphp
                            @foreach($sessions as $pIdx => $jadwal)
                                @php
                                    $tglLabel = \Illuminate\Support\Carbon::parse($jadwal->tanggal_sesi)->format('d/m');
                                    $tooltip = trim(($jadwal->kelompok?->nama_kelompok ?? '') . ' — ' . $tglLabel . ($jadwal->materi_pembahasan ? ' — ' . $jadwal->materi_pembahasan : ''));
                                @endphp
                                <th class="rp-th-sub" title="{{ $tooltip }}" style="min-width: 50px; {{ $pIdx === $lastIdx ? 'border-right: 2px solid #cbd5e1;' : '' }}">
                                    <span>P{{ $pIdx + 1 }}</span>
                                    <div style="font-size: 0.625rem; color: #6b7280; font-weight: normal; margin-top: 1px;">{{ $tglLabel }}</div>
                                </th>
                            @endforeach
                        @endforeach

                        <th class="rp-th-sub" style="width: 38px; color: #15803d; border-left: 2px solid #cbd5e1;">H</th>
                        <th class="rp-th-sub" style="width: 38px; color: #1d4ed8;">I</th>
                        <th class="rp-th-sub" style="width: 38px; color: #b45309;">S</th>
                        <th class="rp-th-sub" style="width: 38px; color: #b91c1c;">A</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($siswas as $index => $s)
                        @php
                            $countH = 0;
                            $countI = 0;
                            $countS = 0;
                            $countA = 0;
                        @endphp
                        <tr class="rp-row">
                            <td class="rp-col-no">
                                {{ $rowStartNumber + $index + 1 }}
                            </td>

                            <td class="rp-col-nama" title="{{ $s->nama_lengkap }}">
                                {{ $s->nama_lengkap }}
                            </td>

                            <td class="rp-col-kelas">
                                {{ $s->kelas ?: ($s->kategori_kelas ?: '-') }}
                            </td>

                            @foreach($data['mapelList'] as $mId => $m)
                                @php
                                    $sessions = $data['sessionsByMapel'][$mId] ?? [];
                                    $lastIdx = count($sessions) - 1;
                                @endphp

                                @foreach($sessions as $pIdx => $jadwal)
                                    @php
                                        $statusHtml = '<span class="rp-status-none">-</span>';
                                        $st = strtolower($data['presensis'][$s->id][$jadwal->id] ?? '');

                                        if ($st === 'hadir') {
                                            $statusHtml = '<span class="rp-status-hadir">HADIR</span>';
                                            $countH++;
                                        } elseif ($st === 'sakit') {
                                            $statusHtml = '<span class="rp-status-sakit">SAKIT</span>';
                                            $countS++;
                                        } elseif ($st === 'izin') {
                                            $statusHtml = '<span class="rp-status-izin">IZIN</span>';
                                            $countI++;
                                        } elseif ($st === 'alpa') {
                                            $statusHtml = '<span class="rp-status-alpa">ALPA</span>';
                                            $countA++;
                                        }
                                    @endphp
                                    <td style="padding: 0.25rem 0.15rem; {{ $pIdx === $lastIdx ? 'border-right: 2px solid #cbd5e1;' : '' }}">
                                        {!! $statusHtml !!}
                                    </td>
                                @endforeach
                            @endforeach

                            <td class="rp-total-h" style="border-left: 2px solid #cbd5e1;">
                                {{ $countH }}
                            </td>
                            <td class="rp-total-i">
                                {{ $countI }}
                            </td>
                            <td class="rp-total-s">
                                {{ $countS }}
                            </td>
                            <td class="rp-total-a">
                                {{ $countA }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $totalCols }}" style="padding: 3rem 1rem; text-align: center; color: #6b7280;">
                                <div style="max-width: 320px; margin: 0 auto; text-align: center;">
                                    <svg style="width: 36px; height: 36px; min-width: 36px; max-width: 36px; margin: 0 auto 0.5rem auto; color: #9ca3af; display: block;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <p style="font-size: 0.875rem; font-weight: 600; color: #374151; margin: 0;">Tidak ada data siswa / presensi</p>
                                    <p style="font-size: 0.75rem; color: #9ca3af; margin: 0.25rem 0 0 0;">Sesuaikan pencarian atau filter di atas.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($siswas, 'hasPages') && $siswas->hasPages())
            <div class="rp-pagination-container">
                <div class="rp-pagination-info">
                    Menampilkan <strong>{{ $siswas->firstItem() }}</strong>–<strong>{{ $siswas->lastItem() }}</strong> dari <strong>{{ $siswas->total() }}</strong> siswa
                </div>

                <div class="rp-pagination-nav">
                    @if($siswas->onFirstPage())
                        <button type="button" class="rp-page-btn rp-page-btn-disabled" disabled>
                            <svg style="width: 16px; height: 16px; min-width: 16px; max-width: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                            <span>Sebelumnya</span>
                        </button>
                    @else
                        <button type="button" wire:click="previousPage" class="rp-page-btn">
                            <svg style="width: 16px; height: 16px; min-width: 16px; max-width: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                            <span>Sebelumnya</span>
                        </button>
                    @endif

                    <div class="rp-pagination-numbers">
                        @php
                            $cur = $siswas->currentPage();
                            $last = $siswas->lastPage();
                            $startPage = max(1, $cur - 2);
                            $endPage = min($last, $cur + 2);
                        @endphp

                        @if($startPage > 1)
                            <button type="button" wire:click="gotoPage(1)" class="rp-num-btn">1</button>
                            @if($startPage > 2)
                                <span class="rp-dots">...</span>
                            @endif
                        @endif

                        @for($p = $startPage; $p <= $endPage; $p++)
                            @if($p === $cur)
                                <button type="button" class="rp-num-btn rp-num-btn-active">{{ $p }}</button>
                            @else
                                <button type="button" wire:click="gotoPage({{ $p }})" class="rp-num-btn">{{ $p }}</button>
                            @endif
                        @endfor

                        @if($endPage < $last)
                            @if($endPage < $last - 1)
                                <span class="rp-dots">...</span>
                            @endif
                            <button type="button" wire:click="gotoPage({{ $last }})" class="rp-num-btn">{{ $last }}</button>
                        @endif
                    </div>

                    @if($siswas->hasMorePages())
                        <button type="button" wire:click="nextPage" class="rp-page-btn">
                            <span>Berikutnya</span>
                            <svg style="width: 16px; height: 16px; min-width: 16px; max-width: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    @else
                        <button type="button" class="rp-page-btn rp-page-btn-disabled" disabled>
                            <span>Berikutnya</span>
                            <svg style="width: 16px; height: 16px; min-width: 16px; max-width: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    @endif
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
