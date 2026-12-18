@extends('layouts.app')

@section('title', 'Formulir Pendaftaran Siswa Baru - Pelita Ilmu Bimbel')

@section('content')
    <!-- SOLID HEADER BANNER -->
    <section class="bg-primary-2 text-white py-10 lg:py-12 relative overflow-hidden">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center relative z-10">
            <p class="text-highlight text-xs sm:text-sm font-headline font-black uppercase tracking-widest mb-3">
                Formulir Pendaftaran Siswa Baru
            </p>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-headline font-extrabold text-white tracking-tight leading-tight">
                Mulai Raih Prestasimu Bersama Kami
            </h1>
            <p class="text-stone-100 text-xs sm:text-sm max-w-xl mx-auto mt-2 font-body font-medium">
                Silakan lengkapi biodata calon siswa di bawah ini. Tim admin Pelita Ilmu akan segera mengonfirmasi pendaftaran Anda via WhatsApp.
            </p>
        </div>
    </section>

    <!-- WIDER MAIN FORM CONTAINER -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 relative z-20 pb-16">
        
        <div class="rounded-3xl border-2 border-black bg-white p-8 sm:p-12 lg:p-14 shadow-xl">
            
            <!-- Flash Alert Success -->
            @if (session('success'))
                <div class="mb-8 p-6 bg-[#193836] text-white rounded-2xl shadow-lg border-2 border-highlight flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-highlight text-void flex items-center justify-center shrink-0 font-black text-lg border border-black">
                        ✓
                    </div>
                    <div>
                        <h3 class="text-base font-headline font-extrabold text-highlight">Pendaftaran Berhasil Terkirim</h3>
                        <p class="text-xs sm:text-sm text-stone-200 mt-1 leading-relaxed font-body">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="mb-8 p-5 bg-red-50 text-red-900 rounded-2xl border-2 border-black text-xs sm:text-sm space-y-1 shadow-sm font-body">
                    <strong class="block font-bold">Mohon periksa kembali isian formulir:</strong>
                    <ul class="list-disc list-inside text-red-600">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('daftar.store') }}" method="POST" class="space-y-10">
                @csrf
                <input type="text" name="website_address" class="hidden" tabindex="-1" autocomplete="off">

                <!-- SECTION 1: DATA CALON SISWA -->
                <div>
                    <div class="flex items-center gap-3 pb-3 mb-6 border-b-2 border-black">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-white font-headline font-extrabold text-sm border border-black shadow-sm">1</span>
                        <h2 class="text-xl sm:text-2xl font-headline font-extrabold text-void">Data Calon Siswa</h2>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Nama Lengkap -->
                        <div class="md:col-span-2">
                            <label for="nama_lengkap" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Nama Lengkap Siswa <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="nama_lengkap"
                                name="nama_lengkap"
                                value="{{ old('nama_lengkap') }}"
                                placeholder="Contoh: Muhammad Rian Pratama"
                                oninput="this.value = this.value.replace(/[0-9]/g, '')"
                                pattern="[^0-9]+"
                                title="Nama lengkap tidak boleh mengandung angka"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void placeholder:text-stone-400 focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                            <p class="mt-1 text-[11px] text-stone-500 font-body">Isi dengan huruf saja (tanpa angka).</p>
                        </div>

                        <!-- Nama Panggilan -->
                        <div class="md:col-span-2">
                            <label for="nama_panggilan" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Nama Panggilan Siswa <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="nama_panggilan"
                                name="nama_panggilan"
                                value="{{ old('nama_panggilan') }}"
                                placeholder="Contoh: Rian"
                                oninput="this.value = this.value.replace(/[0-9]/g, '')"
                                pattern="[^0-9]+"
                                title="Nama panggilan tidak boleh mengandung angka"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void placeholder:text-stone-400 focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                            <p class="mt-1 text-[11px] text-stone-500 font-body">Isi dengan huruf saja (tanpa angka).</p>
                        </div>

                        <!-- Tanggal Lahir -->
                        <div>
                            <label for="tanggal_lahir" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Tanggal Lahir Siswa <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                id="tanggal_lahir"
                                name="tanggal_lahir"
                                max="{{ date('Y-m-d') }}"
                                value="{{ old('tanggal_lahir') }}"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                        </div>

                        <!-- Asal Sekolah -->
                        <div class="md:col-span-2">
                            <label for="asal_sekolah" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Asal Sekolah <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="asal_sekolah"
                                name="asal_sekolah"
                                value="{{ old('asal_sekolah') }}"
                                placeholder="Contoh: SD Negeri Manyaran 01 / SMP Negeri 1 Semarang"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void placeholder:text-stone-400 focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                        </div>

                        <!-- Kelas (Dipilih dahulu -> otomatis mengisi & mengunci Jenjang) -->
                        <div>
                            <label for="kelas" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Tingkat Kelas <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="kelas"
                                name="kelas"
                                onchange="handleKelasChange()"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                                <option value="">-- Pilih Tingkat Kelas --</option>
                                <optgroup label="TK">
                                    <option value="TK A">TK A</option>
                                    <option value="TK B">TK B</option>
                                </optgroup>
                                <optgroup label="SD (Sekolah Dasar)">
                                    <option value="Kelas 1 SD">Kelas 1 SD</option>
                                    <option value="Kelas 2 SD">Kelas 2 SD</option>
                                    <option value="Kelas 3 SD">Kelas 3 SD</option>
                                    <option value="Kelas 4 SD">Kelas 4 SD</option>
                                    <option value="Kelas 5 SD">Kelas 5 SD</option>
                                    <option value="Kelas 6 SD">Kelas 6 SD</option>
                                </optgroup>
                                <optgroup label="SMP (Menengah Pertama)">
                                    <option value="Kelas 7 SMP">Kelas 7 SMP</option>
                                    <option value="Kelas 8 SMP">Kelas 8 SMP</option>
                                    <option value="Kelas 9 SMP">Kelas 9 SMP</option>
                                </optgroup>
                                <optgroup label="SMA / SMK &amp; UTBK">
                                    <option value="Kelas 10 SMA">Kelas 10 SMA / SMK</option>
                                    <option value="Kelas 11 SMA">Kelas 11 SMA / SMK</option>
                                    <option value="Kelas 12 SMA">Kelas 12 SMA / SMK</option>
                                    <option value="Alumni / Gap Year (Persiapan UTBK)">Alumni / Gap Year (Persiapan UTBK)</option>
                                </optgroup>
                            </select>
                        </div>

                        <!-- Jenjang Pendidikan (Otomatis & Terkunci sesuai Tingkat Kelas) -->
                        <div>
                            <label for="jenjang" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Jenjang Pendidikan <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" id="jenjang_hidden" name="jenjang" value="{{ old('jenjang', request('jenjang', '')) }}">
                            <select
                                id="jenjang"
                                disabled
                                class="w-full rounded-xl border-2 border-black bg-stone-200 px-5 py-3.5 text-sm text-void opacity-80 cursor-not-allowed font-body"
                            >
                                <option value="">-- Otomatis Terisi dari Kelas --</option>
                                <option value="TK" {{ old('jenjang', request('jenjang')) == 'TK' ? 'selected' : '' }}>TK</option>
                                <option value="SD" {{ old('jenjang', request('jenjang')) == 'SD' ? 'selected' : '' }}>SD (Sekolah Dasar)</option>
                                <option value="SMP" {{ old('jenjang', request('jenjang')) == 'SMP' ? 'selected' : '' }}>SMP (Menengah Pertama)</option>
                                <option value="SMA" {{ old('jenjang', request('jenjang')) == 'SMA' ? 'selected' : '' }}>SMA / SMK / UTBK SNBT</option>
                            </select>
                            <p class="text-[11px] text-stone-500 mt-1 font-body">Terisi otomatis dan terkunci sesuai tingkat kelas agar tidak terjadi kesalahan.</p>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: PILIHAN PROGRAM & KATEGORI -->
                <div class="pt-6 border-t-2 border-black">
                    <div class="flex items-center gap-3 pb-3 mb-6 border-b-2 border-black">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-white font-headline font-extrabold text-sm border border-black shadow-sm">2</span>
                        <h2 class="text-xl sm:text-2xl font-headline font-extrabold text-void">Pilihan Program & Kategori</h2>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Kategori Kelas Radio -->
                        <div class="md:col-span-2">
                            <label class="block text-xs sm:text-sm font-bold text-void mb-2 font-subtitle">
                                Kategori Kelas <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <label class="flex items-center p-4 rounded-xl border-2 border-black cursor-pointer transition-all bg-white text-void shadow-sm hover:border-primary">
                                    <input
                                        type="radio"
                                        name="kategori_kelas"
                                        value="Reguler"
                                        onchange="handleKategoriChange()"
                                        checked
                                        class="h-4 w-4 text-primary border-black focus:ring-0"
                                    >
                                    <div class="ml-3">
                                        <span class="text-sm font-headline font-bold block">Reguler</span>
                                        <span class="text-xs text-stone-500 font-body">Reguler (Kelas Kelompok @90 Menit) — Mulai Rp 130.000/bln</span>
                                    </div>
                                </label>

                                <label class="flex items-center p-4 rounded-xl border-2 border-black cursor-pointer transition-all bg-white text-void shadow-sm hover:border-primary">
                                    <input
                                        type="radio"
                                        name="kategori_kelas"
                                        value="Privat"
                                        onchange="handleKategoriChange()"
                                        class="h-4 w-4 text-primary border-black focus:ring-0"
                                    >
                                    <div class="ml-3">
                                        <span class="text-sm font-headline font-bold block">Privat</span>
                                        <span class="text-xs text-stone-500 font-body">Privat (1-on-1 Intensif — Durasi 90 Menit, Harga Ditentukan Admin)</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Minat Program Dropdown (Disembunyikan untuk Kelas 12 SMA & Alumni) -->
                        <div id="program-container" class="md:col-span-2">
                            <label for="minat_program" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Pilih Program Belajar <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" id="minat_program_hidden" name="minat_program" value="" disabled>
                            <select
                                id="minat_program"
                                name="minat_program"
                                onchange="updateMapelOptions()"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body disabled:opacity-50 disabled:bg-stone-200"
                            >
                                <option value="">-- Pilih Tingkat Kelas Terlebih Dahulu --</option>
                            </select>
                            <p class="text-xs text-stone-500 mt-1 font-body">Pilihan program belajar disesuaikan otomatis dengan tingkat kelas yang dipilih.</p>
                        </div>

                        <!-- DINAMIS MATA PELAJARAN -->
                        <div id="mapel-container" class="md:col-span-2 hidden pt-3">
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-void font-subtitle mb-1.5">
                                    Pilih Mata Pelajaran <span class="text-rose-500">*</span>
                                </label>
                                <div class="mb-3">
                                    <span id="mapel-limit-badge" class="inline-flex items-center bg-primary text-white text-[11px] font-bold px-3 py-1 rounded-full border border-black shadow-sm font-body">
                                        Terpilih: 0 / 3
                                    </span>
                                </div>
                            </div>
                            <p id="mapel-info-text" class="text-xs text-stone-600 mb-3 font-body">
                                Silakan centang mata pelajaran yang ingin diambil sesuai kuota paket program:
                            </p>

                            <div id="mapel-checkboxes" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <!-- Dynamic Checkboxes -->
                            </div>

                            <!-- ESTIMASI PEMBAYARAN AKHIR OTOMATIS -->
                            <div id="estimasi-biaya-box" class="hidden mt-5 p-4 rounded-xl border-2 border-black bg-[#f0fdfa] text-void shadow-sm">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div>
                                        <span class="block text-[11px] font-headline font-black uppercase tracking-wider text-primary">Perkiraan Total Biaya Bulanan (SPP)</span>
                                        <span id="estimasi-biaya-rincian" class="block text-xs text-stone-600 font-body mt-0.5"></span>
                                    </div>
                                    <div id="estimasi-biaya-total" class="font-headline text-xl font-black text-[#193836]">
                                        Rp 0/bln
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: DATA ORANG TUA & KONTAK -->
                <div class="pt-6 border-t-2 border-black">
                    <div class="flex items-center gap-3 pb-3 mb-6 border-b-2 border-black">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-white font-headline font-extrabold text-sm border border-black shadow-sm">3</span>
                        <h2 class="text-xl sm:text-2xl font-headline font-extrabold text-void">Data Orang Tua & Kontak</h2>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Nama Ortu -->
                        <div class="md:col-span-2">
                            <label for="nama_wali" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Nama Orang Tua / Wali <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="nama_wali"
                                name="nama_ortu"
                                value="{{ old('nama_ortu') }}"
                                placeholder="Contoh: Bapak Hendra / Ibu Sri"
                                oninput="this.value = this.value.replace(/[0-9]/g, '')"
                                pattern="[^0-9]+"
                                title="Nama orang tua / wali tidak boleh mengandung angka"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void placeholder:text-stone-400 focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                            <p class="mt-1 text-[11px] text-stone-500 font-body">Isi dengan huruf saja (tanpa angka).</p>
                        </div>

                        <!-- No WA Ortu -->
                        <div>
                            <label for="nomor_wali" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Nomor WhatsApp Orang Tua <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="tel"
                                id="nomor_wali"
                                name="no_telp_ortu"
                                value="{{ old('no_telp_ortu') }}"
                                placeholder="Contoh: 081234567890"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                required
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void placeholder:text-stone-400 focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                            <p class="mt-1.5 text-xs text-stone-600 font-body">Format: Hanya angka (contoh: 081234567890).</p>
                            <p class="text-xs text-stone-500 font-body">Digunakan untuk konfirmasi pendaftaran & jadwal belajar.</p>
                        </div>

                        <!-- No Telp Siswa -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="nomor_telepon_siswa" class="block text-xs sm:text-sm font-bold text-void font-subtitle">
                                    Nomor WhatsApp / HP Siswa
                                </label>
                                <span class="text-[11px] text-stone-700 bg-stone-100 px-2 py-0.5 rounded-md border border-black font-body">Opsional</span>
                            </div>
                            <input
                                type="tel"
                                id="nomor_telepon_siswa"
                                name="no_telp_siswa"
                                value="{{ old('no_telp_siswa') }}"
                                placeholder="Contoh: 081234567890"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void placeholder:text-stone-400 focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                            >
                            <p class="mt-1.5 text-xs text-stone-500 font-body">Format: Hanya angka. Boleh dikosongkan untuk siswa jenjang TK / SD.</p>
                        </div>
                    </div>
                </div>

                <!-- SECTION 4: ALAMAT TEMPAT TINGGAL -->
                <div class="pt-6 border-t-2 border-black">
                    <div class="flex items-center gap-3 pb-3 mb-6 border-b-2 border-black">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-white font-headline font-extrabold text-sm border border-black shadow-sm">4</span>
                        <h2 class="text-xl sm:text-2xl font-headline font-extrabold text-void">Alamat Tempat Tinggal</h2>
                    </div>
                    <div>
                        <label for="alamat_rumah" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                            Alamat Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="alamat_rumah"
                            name="alamat_rumah"
                            rows="3"
                            placeholder="Contoh: Jl. Rorojonggrang Barat No. 12 RT 03 RW 08, Manyaran, Semarang Barat"
                            required
                            class="w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void placeholder:text-stone-400 focus:border-primary focus:bg-white focus:outline-none transition-all resize-none shadow-sm font-body"
                        >{{ old('alamat_rumah') }}</textarea>
                    </div>
                </div>

                <!-- SECTION 5: PILIHAN BIAYA PENDAFTARAN -->
                <div class="pt-6 border-t-2 border-black">
                    <div class="flex items-center gap-3 pb-3 mb-6 border-b-2 border-black">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-white font-headline font-extrabold text-sm border border-black shadow-sm">5</span>
                        <h2 class="text-xl sm:text-2xl font-headline font-extrabold text-void">Pilihan Biaya Pendaftaran</h2>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                Paket Pendaftaran <span class="text-rose-500">*</span>
                            </label>
                            <p class="text-xs text-stone-600 mb-3 font-body">Silakan tentukan salah satu opsi biaya pendaftaran di bawah ini:</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Opsi 1: Hanya Pendaftaran -->
                            <label class="flex items-start p-4 rounded-xl border-2 border-black cursor-pointer transition-all bg-white text-void shadow-sm hover:border-primary">
                                <input
                                    type="radio"
                                    name="paket_pendaftaran"
                                    value="Hanya Pendaftaran"
                                    id="paket_hanya_pendaftaran"
                                    onchange="handlePaketPendaftaranChange()"
                                    {{ old('paket_pendaftaran') == 'Hanya Pendaftaran' ? 'checked' : '' }}
                                    required
                                    class="h-4 w-4 mt-1 text-primary border-black focus:ring-0"
                                >
                                <div class="ml-3">
                                    <span class="text-sm font-headline font-bold block text-void">Hanya Pendaftaran (Rp 35.000)</span>
                                    <span class="text-xs text-stone-500 font-body mt-0.5 block">Biaya administrasi pendaftaran standar tanpa merchandise kaos bimbel: Rp 35.000.</span>
                                </div>
                            </label>

                            <!-- Opsi 2: Dengan Kaos -->
                            <label class="flex items-start p-4 rounded-xl border-2 border-black cursor-pointer transition-all bg-white text-void shadow-sm hover:border-primary">
                                <input
                                    type="radio"
                                    name="paket_pendaftaran"
                                    value="Dengan Kaos (+Rp75.000)"
                                    id="paket_dengan_kaos"
                                    onchange="handlePaketPendaftaranChange()"
                                    {{ old('paket_pendaftaran') == 'Dengan Kaos (+Rp75.000)' ? 'checked' : '' }}
                                    required
                                    class="h-4 w-4 mt-1 text-primary border-black focus:ring-0"
                                >
                                <div class="ml-3">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-headline font-bold block text-void">Dengan Kaos (Total Rp 75.000)</span>
                                        <span class="text-[10px] font-headline font-black bg-highlight text-void px-2 py-0.5 rounded-full border border-black shadow-sm">SPESIAL</span>
                                    </div>
                                    <span class="text-xs text-stone-500 font-body mt-0.5 block">Total Rp 75.000 (harga sama semua ukuran) mendapatkan 1 pcs kaos resmi Pelita Ilmu &amp; GRATIS biaya pendaftaran.</span>
                                </div>
                            </label>
                        </div>

                        <!-- Dropdown Ukuran Kaos & Size Chart -->
                        <div id="container-ukuran-kaos" class="{{ old('paket_pendaftaran') == 'Dengan Kaos (+Rp75.000)' ? '' : 'hidden' }} pt-3 space-y-4">
                            <div>
                                <label for="ukuran_kaos" class="block text-xs sm:text-sm font-bold text-void mb-1.5 font-subtitle">
                                    Pilih Ukuran Kaos (Semua Ukuran Rp 75.000) <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="ukuran_kaos"
                                    name="ukuran_kaos"
                                    class="w-full sm:w-1/2 rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body"
                                >
                                    <option value="">-- Pilih Ukuran Kaos --</option>
                                    <optgroup label="Ukuran Anak (Kids)">
                                        <option value="Kids XS" {{ old('ukuran_kaos') == 'Kids XS' ? 'selected' : '' }}>Kids XS (27 x 40 cm)</option>
                                        <option value="Kids S" {{ old('ukuran_kaos') == 'Kids S' ? 'selected' : '' }}>Kids S (31 x 44 cm)</option>
                                        <option value="Kids M" {{ old('ukuran_kaos') == 'Kids M' ? 'selected' : '' }}>Kids M (36 x 48 cm)</option>
                                        <option value="Kids L" {{ old('ukuran_kaos') == 'Kids L' ? 'selected' : '' }}>Kids L (40 x 52 cm)</option>
                                        <option value="Kids XL" {{ old('ukuran_kaos') == 'Kids XL' ? 'selected' : '' }}>Kids XL (44 x 56 cm)</option>
                                    </optgroup>
                                    <optgroup label="Ukuran Dewasa">
                                        <option value="Dewasa XS" {{ old('ukuran_kaos') == 'Dewasa XS' ? 'selected' : '' }}>Dewasa XS (64 x 44 cm)</option>
                                        <option value="Dewasa S" {{ old('ukuran_kaos') == 'Dewasa S' ? 'selected' : '' }}>Dewasa S (67 x 46 cm)</option>
                                        <option value="Dewasa M" {{ old('ukuran_kaos') == 'Dewasa M' ? 'selected' : '' }}>Dewasa M (69 x 49 cm)</option>
                                        <option value="Dewasa L" {{ old('ukuran_kaos') == 'Dewasa L' ? 'selected' : '' }}>Dewasa L (72 x 52 cm)</option>
                                        <option value="Dewasa XL" {{ old('ukuran_kaos') == 'Dewasa XL' ? 'selected' : '' }}>Dewasa XL (75 x 55 cm)</option>
                                        <option value="Dewasa 2XL" {{ old('ukuran_kaos') == 'Dewasa 2XL' ? 'selected' : '' }}>Dewasa 2XL (78 x 58 cm)</option>
                                    </optgroup>
                                </select>
                            </div>

                            <!-- Size Chart Berdampingan (Klik untuk Pop-out Modal) -->
                            <div>
                                <p class="text-xs font-bold text-void mb-2 font-subtitle">Panduan Ukuran Kaos (Klik gambar untuk memperbesar):</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <button type="button" onclick="openSizeChartModal('{{ asset('images/size-chart-kids.jpg') }}', 'Size Chart Kaos Anak (Kids)')" class="group text-left rounded-2xl border-2 border-black overflow-hidden bg-black shadow-sm hover:shadow-md transition-all cursor-zoom-in">
                                        <img src="{{ asset('images/size-chart-kids.jpg') }}" alt="Size Chart Kaos Anak" class="w-full h-56 object-contain bg-black group-hover:scale-[1.02] transition-transform duration-200">
                                        <div class="bg-stone-100 px-3 py-2 text-xs font-headline font-bold text-void border-t-2 border-black flex items-center justify-between">
                                            <span>Size Chart Kids (XS - XL)</span>
                                            <span class="text-primary">Perbesar</span>
                                        </div>
                                    </button>
                                    <button type="button" onclick="openSizeChartModal('{{ asset('images/size-chart-dewasa.jpg') }}', 'Size Chart Kaos Dewasa')" class="group text-left rounded-2xl border-2 border-black overflow-hidden bg-black shadow-sm hover:shadow-md transition-all cursor-zoom-in">
                                        <img src="{{ asset('images/size-chart-dewasa.jpg') }}" alt="Size Chart Kaos Dewasa" class="w-full h-56 object-contain bg-black group-hover:scale-[1.02] transition-transform duration-200">
                                        <div class="bg-stone-100 px-3 py-2 text-xs font-headline font-bold text-void border-t-2 border-black flex items-center justify-between">
                                            <span>Size Chart Dewasa (XS - 2XL)</span>
                                            <span class="text-primary">Perbesar</span>
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SUBMIT ACTION AREA -->
                <div class="pt-6 border-t-2 border-black space-y-4">
                    <x-turnstile class="flex justify-end" />

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        
                        <!-- BACK BUTTON -->
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex items-center justify-center rounded-full border-2 border-black bg-white px-6 py-3.5 text-sm font-headline font-extrabold text-void hover:bg-stone-50 transition-all text-center shadow-sm"
                        >
                            Kembali ke Beranda
                        </a>

                        <!-- ANTI-METAL STYLED SUBMIT BUTTON -->
                        <button
                            type="submit"
                            id="btn-submit-pendaftaran"
                            class="group/btn relative inline-flex h-12 min-w-[280px] items-center justify-center overflow-hidden rounded-xl bg-[#193836] active:scale-[0.98] transition-transform cursor-pointer border-2 border-black shadow-md"
                        >
                            <span class="relative z-20 flex items-center justify-center font-headline font-extrabold text-sm text-white group-hover/btn:text-[#193836] pl-14 pr-6 transition-colors duration-300">
                                KIRIM PENDAFTARAN SEKARANG
                            </span>
                            <span aria-hidden="true" class="absolute bottom-1 left-1 top-1 z-10 flex w-9 items-center justify-center overflow-hidden rounded-lg bg-highlight transition-[width] duration-300 ease-[cubic-bezier(0.65,0,0.35,1)] group-hover/btn:w-[calc(100%-0.5rem)]">
                                <svg width="14" height="16" viewBox="0 0 14 16" class="shrink-0 overflow-visible">
                                    <g fill="#193836">
                                        <circle cx="2" cy="2" r="1" class="bd-dot" style="animation-delay:0s"/>
                                        <circle cx="5" cy="5" r="1" class="bd-dot" style="animation-delay:0.05s"/>
                                        <circle cx="8" cy="8" r="1" class="bd-dot" style="animation-delay:0.1s"/>
                                        <circle cx="5" cy="11" r="1" class="bd-dot" style="animation-delay:0.15s"/>
                                        <circle cx="2" cy="14" r="1" class="bd-dot" style="animation-delay:0.2s"/>
                                        <circle cx="6" cy="2" r="1" class="bd-dot" style="animation-delay:0.05s"/>
                                        <circle cx="9" cy="5" r="1" class="bd-dot" style="animation-delay:0.1s"/>
                                        <circle cx="12" cy="8" r="1" class="bd-dot" style="animation-delay:0.15s"/>
                                        <circle cx="9" cy="11" r="1" class="bd-dot" style="animation-delay:0.2s"/>
                                        <circle cx="6" cy="14" r="1" class="bd-dot" style="animation-delay:0.25s"/>
                                    </g>
                                </svg>
                            </span>
                        </button>
                    </div>

                    <div class="mt-5 text-center text-xs text-stone-500 font-body">
                        Data pendaftaran Anda aman dan langsung diproses secara privat oleh manajemen Bimbel Pelita Ilmu.
                    </div>
                </div>

            </form>
        </div>
    </div>

    <!-- JAVASCRIPT DINAMIS KELAS, PROGRAM & CHECKBOX MATA PELAJARAN -->
    <script>
        const smpMapelBase = ['Matematika', 'IPA', 'Bahasa Inggris', 'Bahasa Indonesia', 'IPS'];
        const smpMapelWithTka = ['Matematika', 'IPA', 'Bahasa Inggris', 'Bahasa Indonesia', 'IPS', 'TKA'];
        const smaMapelList = [
            'Matematika Wajib',
            'Matematika Lanjut',
            'Fisika',
            'Kimia',
            'Biologi',
            'Bahasa Inggris',
            'Bahasa Indonesia',
            'Ekonomi',
            'Sosiologi',
            'TKA'
        ];

        const utbkMapelList = [
            'Penalaran Umum',
            'Pengetahuan dan Pemahaman Umum',
            'Kemampuan Memahami Bacaan dan Menulis',
            'Pengetahuan Kuantitatif',
            'Literasi Bahasa Indonesia',
            'Literasi Bahasa Inggris',
            'Penalaran Matematika'
        ];

        const regulerSmaHarga = { 1: 130000, 2: 220000, 3: 290000, 4: 350000, 5: 400000, 6: 450000 };
        const utbkStandaloneHarga = { 1: 130000, 2: 230000, 3: 320000, 4: 410000, 5: 490000, 6: 570000, 7: 640000 };
        const utbkPaketHematHarga = { 1: 120000, 2: 200000, 3: 280000, 4: 340000, 5: 400000, 6: 450000, 7: 500000 };

        const mapelData = {
            'TK': ['Membaca & Calistung', 'Mengaji / Iqro', 'Bahasa Inggris Dasar'],
            'SD Kelas 1-5': ['Matematika', 'Bahasa Indonesia', 'IPA', 'IPS', 'Bahasa Inggris', 'Tematik'],
            'SD Kelas 6': ['Matematika', 'Bahasa Indonesia', 'IPA', 'Bahasa Inggris', 'TKA SD', 'Persiapan Ujian Sekolah'],
            'SD Khusus TKA': ['TKA Matematika SD', 'TKA Bahasa Indonesia SD', 'TKA Sains SD'],
            'SMP 1 Mapel': smpMapelWithTka,
            'SMP 2 Mapel': smpMapelWithTka,
            'SMP 3 Mapel': smpMapelWithTka,
            'SMP 4 Mapel': smpMapelWithTka,
            'SMP 5 Mapel': smpMapelWithTka,
            'SMP 6 Mapel': smpMapelWithTka,
            'SMP TKA 1 Mapel': ['TKA Matematika SMP', 'TKA Bahasa Indonesia SMP', 'TKA Bahasa Inggris SMP', 'TKA IPA SMP'],
            'SMP TKA 2 Mapel': ['TKA Matematika SMP', 'TKA Bahasa Indonesia SMP', 'TKA Bahasa Inggris SMP', 'TKA IPA SMP'],
            'SMA 1 Mapel': smaMapelList,
            'SMA 2 Mapel': smaMapelList,
            'SMA 3 Mapel': smaMapelList,
            'SMA 4 Mapel': smaMapelList,
            'SMA 5 Mapel': smaMapelList,
            'SMA 6 Mapel': smaMapelList,
            'SMA TKA 1 Mapel': ['TKA Matematika SMA', 'TKA Bahasa Indonesia SMA', 'TKA Bahasa Inggris SMA', 'TKA Fisika', 'TKA Kimia', 'TKA Biologi'],
            'SMA TKA 2 Mapel': ['TKA Matematika SMA', 'TKA Bahasa Indonesia SMA', 'TKA Bahasa Inggris SMA', 'TKA Fisika', 'TKA Kimia', 'TKA Biologi'],
        };

        const programPrices = {
            'TK': 195000,
            'SD Kelas 1-5': 195000,
            'SD Kelas 6': 250000,
            'SD Khusus TKA': 160000,
            'SMP 1 Mapel': 110000,
            'SMP 2 Mapel': 180000,
            'SMP 3 Mapel': 240000,
            'SMP 4 Mapel': 290000,
            'SMP 5 Mapel': 340000,
            'SMP 6 Mapel': 390000,
            'SMP TKA 1 Mapel': 130000,
            'SMP TKA 2 Mapel': 210000,
            'SMA 1 Mapel': 130000,
            'SMA 2 Mapel': 220000,
            'SMA 3 Mapel': 290000,
            'SMA 4 Mapel': 350000,
            'SMA 5 Mapel': 400000,
            'SMA 6 Mapel': 450000,
            'SMA TKA 1 Mapel': 150000,
            'SMA TKA 2 Mapel': 250000,
        };

        function resolveJenjangFromKelas(kelas) {
            if (!kelas) return '';
            if (kelas.startsWith('TK')) return 'TK';
            if (kelas.includes('SD')) return 'SD';
            if (kelas.includes('SMP')) return 'SMP';
            if (kelas.includes('SMA') || kelas.includes('Alumni') || kelas.includes('Gap Year')) return 'SMA';
            return '';
        }

        const programsByJenjang = {
            'TK': [
                { value: 'TK', label: 'TK — Calistung, Mengaji, B. Inggris (3x/minggu @90 menit — Rp 195.000/bln)' }
            ],
            'SD': [
                { value: 'SD Kelas 1-5', label: 'SD Kelas 1–5 — Semua Mapel (3x/minggu @90 menit — Rp 195.000/bln)', kelasFilter: ['Kelas 1 SD', 'Kelas 2 SD', 'Kelas 3 SD', 'Kelas 4 SD', 'Kelas 5 SD'] },
                { value: 'SD Kelas 6', label: 'SD Kelas 6 — Reguler + TKA (4x/minggu @90 menit — Rp 250.000/bln)', kelasFilter: ['Kelas 6 SD'] },
                { value: 'SD Khusus TKA', label: 'SD Hanya TKA — 2x Pertemuan/minggu (Rp 160.000/bln)', kelasFilter: ['Kelas 1 SD', 'Kelas 2 SD', 'Kelas 3 SD', 'Kelas 4 SD', 'Kelas 5 SD', 'Kelas 6 SD'] }
            ],
            'SMP': [
                { value: 'SMP 1 Mapel', label: 'SMP — 1 Mata Pelajaran (Rp 110.000/bln)' },
                { value: 'SMP 2 Mapel', label: 'SMP — 2 Mata Pelajaran (Rp 180.000/bln)' },
                { value: 'SMP 3 Mapel', label: 'SMP — 3 Mata Pelajaran (Rp 240.000/bln)' },
                { value: 'SMP 4 Mapel', label: 'SMP — 4 Mata Pelajaran (Rp 290.000/bln)' },
                { value: 'SMP 5 Mapel', label: 'SMP — 5 Mata Pelajaran (Rp 340.000/bln)' },
                { value: 'SMP 6 Mapel', label: 'SMP — 6 Mata Pelajaran (Kelas 8 & 9) (Rp 390.000/bln)', kelasFilter: ['Kelas 8 SMP', 'Kelas 9 SMP'] },
                { value: 'SMP TKA 1 Mapel', label: 'SMP — 1 TKA (Khusus Kelas 8 & 9) (Rp 130.000/bln)', kelasFilter: ['Kelas 8 SMP', 'Kelas 9 SMP'] },
                { value: 'SMP TKA 2 Mapel', label: 'SMP — 2 TKA (Khusus Kelas 8 & 9) (Rp 210.000/bln)', kelasFilter: ['Kelas 8 SMP', 'Kelas 9 SMP'] }
            ],
            'SMA': [
                { value: 'SMA 1 Mapel', label: 'SMA — 1 Mata Pelajaran (Rp 130.000/bln)' },
                { value: 'SMA 2 Mapel', label: 'SMA — 2 Mata Pelajaran (Rp 220.000/bln)' },
                { value: 'SMA 3 Mapel', label: 'SMA — 3 Mata Pelajaran (Rp 290.000/bln)' },
                { value: 'SMA 4 Mapel', label: 'SMA — 4 Mata Pelajaran (Rp 350.000/bln)' },
                { value: 'SMA 5 Mapel', label: 'SMA — 5 Mata Pelajaran (Rp 400.000/bln)' },
                { value: 'SMA 6 Mapel', label: 'SMA — 6 Mata Pelajaran (Rp 450.000/bln)' },
                { value: 'SMA TKA 1 Mapel', label: 'SMA — 1 Mapel TKA (Khusus Kelas 11) (Rp 150.000/bln)', kelasFilter: ['Kelas 11 SMA'] },
                { value: 'SMA TKA 2 Mapel', label: 'SMA — 2 Mapel TKA (Khusus Kelas 11) (Rp 250.000/bln)', kelasFilter: ['Kelas 11 SMA'] }
            ]
        };

        const initialJenjang = @json(old('jenjang', request('jenjang', '')));
        const initialKelas = @json(old('kelas', old('tingkat_kelas', '')));
        const initialProgram = @json(old('minat_program', ''));
        let initialMapels = @json(old('mata_pelajaran', []));

        function isKelas12OrAlumni(kelas) {
            return kelas === 'Kelas 12 SMA' || (kelas && (kelas.includes('Alumni') || kelas.includes('Gap Year')));
        }

        function handleKelasChange(preserve = false) {
            const jenjangSelect = document.getElementById('jenjang');
            const jenjangHidden = document.getElementById('jenjang_hidden');
            const kelasSelect = document.getElementById('kelas');
            const programSelect = document.getElementById('minat_program');
            const programHidden = document.getElementById('minat_program_hidden');
            const programContainer = document.getElementById('program-container');
            const mapelContainer = document.getElementById('mapel-container');

            if (!jenjangSelect || !kelasSelect || !programSelect) return;

            const selectedKelas = kelasSelect.value;
            const resolvedJenjang = resolveJenjangFromKelas(selectedKelas);

            jenjangSelect.value = resolvedJenjang;
            if (jenjangHidden) jenjangHidden.value = resolvedJenjang;

            programSelect.innerHTML = '';

            if (!selectedKelas || !resolvedJenjang) {
                if (programContainer) programContainer.classList.remove('hidden');
                programSelect.disabled = true;
                programSelect.required = true;
                if (programHidden) { programHidden.disabled = true; programHidden.value = ''; }
                programSelect.innerHTML = '<option value="">-- Pilih Tingkat Kelas Terlebih Dahulu --</option>';
                if (mapelContainer) mapelContainer.classList.add('hidden');
                return;
            }

            // Kelas 12 SMA / Alumni: hilangkan dropdown program, langsung tampilkan box pilihan mapel Reguler + UTBK
            if (isKelas12OrAlumni(selectedKelas)) {
                if (programContainer) programContainer.classList.add('hidden');
                programSelect.disabled = true;
                programSelect.required = false;
                if (programHidden) {
                    programHidden.disabled = false;
                    programHidden.value = 'SMA Kelas 12 / UTBK';
                }
                renderKelas12MapelBoxes();
                return;
            }

            // TK s.d. SMA Kelas 11: tampilkan dropdown program terfilter per kelas
            if (programContainer) programContainer.classList.remove('hidden');
            programSelect.disabled = false;
            programSelect.required = true;
            if (programHidden) { programHidden.disabled = true; programHidden.value = ''; }

            const kategoriRadio = document.querySelector('input[name="kategori_kelas"]:checked');
            const isPrivat = kategoriRadio && kategoriRadio.value === 'Privat';

            programSelect.innerHTML = '<option value="">-- Pilih Program Belajar --</option>';
            const programList = programsByJenjang[resolvedJenjang] || [];
            const previousSelected = programSelect.value;
            programList.forEach((prog) => {
                if (prog.kelasFilter && !prog.kelasFilter.includes(selectedKelas)) {
                    return;
                }
                const opt = document.createElement('option');
                opt.value = prog.value;
                opt.textContent = getProgramLabel(prog, isPrivat);
                programSelect.appendChild(opt);
            });

            if (preserve && previousSelected) {
                programSelect.value = previousSelected;
            } else if (preserve && initialProgram) {
                programSelect.value = initialProgram;
            } else if (programSelect.options.length > 1 && !preserve) {
                programSelect.selectedIndex = 1;
            }

            updateMapelOptions();
        }

        function handleKategoriChange() {
            const currentChecked = Array.from(document.querySelectorAll('.mapel-cb:checked')).map((el) => el.value);
            if (currentChecked.length > 0) {
                initialMapels = currentChecked;
            }
            handleKelasChange(true);
        }

        function getProgramLabel(prog, isPrivat) {
            if (!isPrivat) return prog.label;
            let textPart = prog.label.replace(/\s*\([^)]*Rp\s*[\d\.]+[^)]*\)/, '');
            return textPart + ' (Privat 90 Menit — Harga Ditentukan Admin)';
        }

        function renderKelas12MapelBoxes() {
            const container = document.getElementById('mapel-container');
            const checkboxesDiv = document.getElementById('mapel-checkboxes');
            const infoText = document.getElementById('mapel-info-text');
            const badge = document.getElementById('mapel-limit-badge');

            if (!container || !checkboxesDiv || !infoText) return;

            container.classList.remove('hidden');
            checkboxesDiv.innerHTML = '';
            infoText.innerHTML = 'Khusus <strong>Kelas 12 SMA &amp; Alumni</strong>: silakan pilih langsung mata pelajaran <strong>Reguler</strong> dan/atau <strong>UTBK</strong>. Mengambil keduanya otomatis mendapat potongan <strong>Paket Hemat</strong>!';

            const regTitle = document.createElement('div');
            regTitle.className = 'col-span-full font-headline text-xs font-black uppercase tracking-wider text-[#193836] pt-1';
            regTitle.textContent = 'Mata Pelajaran Reguler SMA';
            checkboxesDiv.appendChild(regTitle);

            smaMapelList.forEach((mapel) => {
                const isChecked = Array.isArray(initialMapels) && initialMapels.includes(mapel);
                const label = document.createElement('label');
                label.className = 'flex items-center gap-2.5 p-3.5 rounded-xl border-2 border-black bg-stone-50 hover:bg-white hover:border-primary cursor-pointer text-xs font-semibold text-void transition-all shadow-sm font-body';
                label.innerHTML = `
                    <input type="checkbox" name="mata_pelajaran[]" value="${mapel}" data-group="reguler" ${isChecked ? 'checked' : ''} onchange="updateKelas12Pricing()" class="mapel-cb h-4 w-4 text-primary rounded border-black focus:ring-0">
                    <span>${mapel}</span>
                `;
                checkboxesDiv.appendChild(label);
            });

            const utbkTitle = document.createElement('div');
            utbkTitle.className = 'col-span-full font-headline text-xs font-black uppercase tracking-wider text-primary pt-3 border-t border-stone-200 mt-1';
            utbkTitle.textContent = 'Mata Pelajaran UTBK / SNBT (Dapat Diskon Paket Hemat jika digabung Reguler)';
            checkboxesDiv.appendChild(utbkTitle);

            utbkMapelList.forEach((mapel) => {
                const isChecked = Array.isArray(initialMapels) && initialMapels.includes(mapel);
                const label = document.createElement('label');
                label.className = 'flex items-center gap-2.5 p-3.5 rounded-xl border-2 border-black bg-[#f0fdfa] hover:bg-white hover:border-primary cursor-pointer text-xs font-semibold text-void transition-all shadow-sm font-body';
                label.innerHTML = `
                    <input type="checkbox" name="mata_pelajaran[]" value="${mapel}" data-group="utbk" ${isChecked ? 'checked' : ''} onchange="updateKelas12Pricing()" class="mapel-cb h-4 w-4 text-primary rounded border-black focus:ring-0">
                    <span>${mapel}</span>
                `;
                checkboxesDiv.appendChild(label);
            });

            if (badge) {
                badge.className = 'inline-flex items-center bg-primary text-white text-[11px] font-bold px-3 py-1 rounded-full border border-black shadow-sm font-body';
            }
            initialMapels = [];
            updateKelas12Pricing();
        }

        function formatRp(num) {
            return 'Rp ' + Number(num || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function updateKelas12Pricing() {
            const regChecked = document.querySelectorAll('.mapel-cb[data-group="reguler"]:checked').length;
            const utbkChecked = document.querySelectorAll('.mapel-cb[data-group="utbk"]:checked').length;
            const totalChecked = regChecked + utbkChecked;
            const badge = document.getElementById('mapel-limit-badge');
            const box = document.getElementById('estimasi-biaya-box');
            const totalEl = document.getElementById('estimasi-biaya-total');
            const rincianEl = document.getElementById('estimasi-biaya-rincian');
            const programHidden = document.getElementById('minat_program_hidden');
            const kategoriRadio = document.querySelector('input[name="kategori_kelas"]:checked');
            const isPrivat = kategoriRadio && kategoriRadio.value === 'Privat';

            if (badge) {
                badge.textContent = `Terpilih: ${totalChecked} Mapel (${regChecked} Reguler, ${utbkChecked} UTBK)`;
            }

            if (programHidden) {
                if (regChecked > 0 && utbkChecked > 0) {
                    programHidden.value = `SMA 12 Reguler ${regChecked} + UTBK ${utbkChecked}`;
                } else if (utbkChecked > 0) {
                    programHidden.value = `SMA 12 UTBK ${utbkChecked} Mapel`;
                } else if (regChecked > 0) {
                    programHidden.value = `SMA 12 Reguler ${regChecked} Mapel`;
                } else {
                    programHidden.value = 'SMA Kelas 12 / UTBK';
                }
            }

            if (!box || !totalEl || !rincianEl) return;

            if (totalChecked === 0) {
                box.classList.add('hidden');
                return;
            }

            box.classList.remove('hidden');

            if (isPrivat) {
                totalEl.textContent = 'Ditentukan Admin';
                rincianEl.textContent = `Privat 90 Menit (${regChecked} Reguler, ${utbkChecked} UTBK) — nominal disepakati bersama Admin.`;
                return;
            }

            const regCost = regChecked > 0 ? (regulerSmaHarga[regChecked] || (400000 + (regChecked - 5) * 50000)) : 0;
            let utbkCost = 0;
            if (utbkChecked > 0) {
                utbkCost = regChecked > 0
                    ? (utbkPaketHematHarga[utbkChecked] || 500000)
                    : (utbkStandaloneHarga[utbkChecked] || 640000);
            }
            const totalCost = regCost + utbkCost;

            totalEl.textContent = formatRp(totalCost) + '/bln';
            if (regChecked > 0 && utbkChecked > 0) {
                rincianEl.textContent = `Reguler ${regChecked} mapel (${formatRp(regCost)}) + UTBK ${utbkChecked} mapel Paket Hemat (${formatRp(utbkCost)})`;
            } else if (utbkChecked > 0) {
                rincianEl.textContent = `Paket UTBK ${utbkChecked} mapel`;
            } else {
                rincianEl.textContent = `Paket Reguler ${regChecked} mapel`;
            }
        }

        function updateStandardPricingBox(selectedProgram) {
            const box = document.getElementById('estimasi-biaya-box');
            const totalEl = document.getElementById('estimasi-biaya-total');
            const rincianEl = document.getElementById('estimasi-biaya-rincian');
            const kategoriRadio = document.querySelector('input[name="kategori_kelas"]:checked');
            const isPrivat = kategoriRadio && kategoriRadio.value === 'Privat';

            if (!box || !totalEl || !rincianEl) return;

            if (isPrivat) {
                box.classList.remove('hidden');
                totalEl.textContent = 'Ditentukan Admin';
                rincianEl.textContent = `${selectedProgram} (Privat 90 Menit) — harga dikonfirmasi oleh Admin.`;
                return;
            }

            const price = programPrices[selectedProgram];
            if (price) {
                box.classList.remove('hidden');
                totalEl.textContent = formatRp(price) + '/bln';
                rincianEl.textContent = `Paket ${selectedProgram} (Reguler)`;
            } else {
                box.classList.add('hidden');
            }
        }

        function getExactMapelRequired(program) {
            const match = program.match(/(\d+)\s*Mapel/i) 
                || program.match(/UTBK\+Reg\s*(\d+)/i) 
                || program.match(/UTBK\s*(\d+)/i) 
                || program.match(/TKA\s*(\d+)/i);
            if (match) return parseInt(match[1]);
            return null; // Otomatis/bebas untuk TK/SD
        }

        function updateMapelOptions() {
            const select = document.getElementById('minat_program');
            const container = document.getElementById('mapel-container');
            const checkboxesDiv = document.getElementById('mapel-checkboxes');
            const infoText = document.getElementById('mapel-info-text');
            const badge = document.getElementById('mapel-limit-badge');

            if (!select || !container || !checkboxesDiv || !infoText) return;

            const selectedProgram = select.value;
            if (!selectedProgram) {
                container.classList.add('hidden');
                document.getElementById('estimasi-biaya-box')?.classList.add('hidden');
                return;
            }

            const jenjangSelect = document.getElementById('jenjang');
            const currentJenjang = jenjangSelect ? jenjangSelect.value : '';

            // Untuk Jenjang TK dan SD: Otomatis mencakup semua mapel (tanpa checkbox manual)
            if (currentJenjang === 'TK' || currentJenjang === 'SD' || selectedProgram === 'TK' || selectedProgram.startsWith('SD')) {
                container.classList.remove('hidden');
                const isTk = currentJenjang === 'TK' || selectedProgram === 'TK';
                const isSdTka = selectedProgram === 'SD Khusus TKA';
                const isSdKelas6 = selectedProgram === 'SD Kelas 6';
                const paketTitle = isTk
                    ? 'Paket Komplit TK — Semua Materi Termasuk Otomatis'
                    : (isSdTka
                        ? 'Paket SD Hanya TKA (2x Pertemuan/minggu)'
                        : (isSdKelas6
                            ? 'Paket SD Kelas 6 — Mapel Reguler + TKA (4x/minggu @90 menit)'
                            : 'Paket SD Kelas 1–5 — Semua Mata Pelajaran Pokok (3x/minggu @90 menit)'));
                const paketDesc = isTk
                    ? 'Untuk jenjang <strong>TK</strong>, bimbingan belajar mencakup Calistung (Membaca, Menulis, Berhitung), Mengaji / Iqro, dan Bahasa Inggris Dasar (3x/minggu @90 menit). Anda tidak perlu mencentang mata pelajaran.'
                    : (isSdTka
                        ? 'Program <strong>SD Hanya TKA</strong> berfokus pada materi TKA Matematika SD, TKA Bahasa Indonesia SD, dan TKA Sains SD (2x pertemuan/minggu). Anda tidak perlu mencentang mata pelajaran.'
                        : (isSdKelas6
                            ? 'Program <strong>SD Kelas 6</strong> mencakup seluruh mata pelajaran pokok + TKA SD &amp; persiapan Ujian Sekolah (4x pertemuan/minggu @90 menit). Anda tidak perlu mencentang mata pelajaran.'
                            : 'Untuk <strong>SD Kelas 1–5</strong>, bimbingan belajar mencakup seluruh mata pelajaran pokok SD (3x pertemuan/minggu @90 menit). Anda tidak perlu mencentang mata pelajaran.'));

                checkboxesDiv.innerHTML = `
                    <div class="col-span-full p-4 rounded-xl border-2 border-emerald-600 bg-emerald-50 text-emerald-950 flex items-start gap-3 shadow-sm font-body">
                        <span class="text-emerald-700 text-lg font-black leading-none">✓</span>
                        <div class="text-xs">
                            <strong class="font-headline font-bold block text-sm mb-1 text-emerald-900">
                                ${paketTitle}
                            </strong>
                            <p class="text-emerald-800 leading-relaxed">
                                ${paketDesc}
                            </p>
                        </div>
                    </div>
                `;
                infoText.textContent = isSdTka
                    ? 'Cakupan materi SD Hanya TKA:'
                    : `Cakupan program untuk jenjang ${isTk ? 'TK' : 'SD'}:`;
                if (badge) {
                    badge.textContent = 'Semua Mapel Otomatis Aktif ✓';
                    badge.className = 'bg-emerald-600 text-white text-[11px] font-bold px-3 py-1 rounded-full border border-black shadow-sm font-body';
                }
                updateStandardPricingBox(selectedProgram);
                return;
            }

            // Untuk Jenjang SMP & SMA: Tampilkan pilihan mata pelajaran sesuai paket
            container.classList.remove('hidden');
            checkboxesDiv.innerHTML = '';

            const selectedKelasNow = document.getElementById('kelas')?.value || '';
            let list = mapelData[selectedProgram] || smaMapelList;
            if (selectedProgram.startsWith('SMP ') && !selectedProgram.startsWith('SMP TKA')) {
                list = (selectedKelasNow === 'Kelas 8 SMP' || selectedKelasNow === 'Kelas 9 SMP')
                    ? smpMapelWithTka
                    : smpMapelBase;
            }
            const exactCount = getExactMapelRequired(selectedProgram);

            if (exactCount !== null) {
                infoText.innerHTML = `Anda memilih <strong>${selectedProgram}</strong>. Wajib mencentang <span class="text-rose-600 font-bold underline">tepat ${exactCount} mata pelajaran</span>:`;
            } else {
                infoText.textContent = `Pilihan mata pelajaran fokus untuk program ${selectedProgram}:`;
            }

            list.forEach((mapel) => {
                const isChecked = Array.isArray(initialMapels) && initialMapels.includes(mapel);
                const label = document.createElement('label');
                label.className = 'flex items-center gap-2.5 p-3.5 rounded-xl border-2 border-black bg-stone-50 hover:bg-white hover:border-primary cursor-pointer text-xs font-semibold text-void transition-all shadow-sm font-body';
                label.innerHTML = `
                    <input type="checkbox" name="mata_pelajaran[]" value="${mapel}" ${isChecked ? 'checked' : ''} onchange="handleMapelCheck(this, ${exactCount})" class="mapel-cb h-4 w-4 text-primary rounded border-black focus:ring-0">
                    <span>${mapel}</span>
                `;
                checkboxesDiv.appendChild(label);
            });
            initialMapels = [];

            updateMapelBadge(exactCount);
            updateStandardPricingBox(selectedProgram);
        }

        function handleMapelCheck(checkbox, exactCount) {
            const programSelect = document.getElementById('minat_program');
            const currentProgram = programSelect ? programSelect.value : '';
            const checkedCount = document.querySelectorAll('.mapel-cb:checked').length;
            if (exactCount !== null && checkedCount > exactCount) {
                checkbox.checked = false;
                alert(`Perhatian: Anda memilih paket ${currentProgram}, kuota maksimal hanya ${exactCount} mata pelajaran. Hapus centang mapel lain terlebih dahulu jika ingin mengganti pilihan.`);
            }
            updateMapelBadge(exactCount);
            if (currentProgram) {
                updateStandardPricingBox(currentProgram);
            }
        }

        function updateMapelBadge(exactCount) {
            const checkedCount = document.querySelectorAll('.mapel-cb:checked').length;
            const badge = document.getElementById('mapel-limit-badge');
            if (!badge) return;

            if (exactCount !== null) {
                if (checkedCount === exactCount) {
                    badge.textContent = `Terpilih: ${checkedCount} / ${exactCount} (Sesuai Kuota Paket ✓)`;
                    badge.className = 'bg-emerald-600 text-white text-[11px] font-bold px-3.5 py-1 rounded-full border border-black shadow-sm font-body animate-pulse';
                } else {
                    const sisa = exactCount - checkedCount;
                    badge.textContent = `Terpilih: ${checkedCount} / ${exactCount} (Kurang ${sisa} Mapel)`;
                    badge.className = 'bg-amber-500 text-white text-[11px] font-bold px-3.5 py-1 rounded-full border border-black shadow-sm font-body';
                }
            } else {
                badge.textContent = `Terpilih: ${checkedCount} Mapel`;
                badge.className = 'bg-primary text-white text-[11px] font-bold px-3.5 py-1 rounded-full border border-black shadow-sm font-body';
            }
        }

        function handlePaketPendaftaranChange() {
            const radioDenganKaos = document.getElementById('paket_dengan_kaos');
            const containerUkuran = document.getElementById('container-ukuran-kaos');
            const selectUkuran = document.getElementById('ukuran_kaos');

            if (radioDenganKaos && radioDenganKaos.checked) {
                if (containerUkuran) containerUkuran.classList.remove('hidden');
                if (selectUkuran) selectUkuran.required = true;
            } else {
                if (containerUkuran) containerUkuran.classList.add('hidden');
                if (selectUkuran) {
                    selectUkuran.required = false;
                    selectUkuran.value = '';
                }
            }
        }

        function closeAllCustomDropdowns(exceptMenu = null) {
            document.querySelectorAll('.custom-select-menu').forEach((menu) => {
                if (menu !== exceptMenu) {
                    menu.classList.add('hidden');
                    const chevron = menu.parentElement?.querySelector('.custom-select-chevron');
                    if (chevron) chevron.classList.remove('rotate-180');
                }
            });
        }

        function enhanceScrollableSelect(selectEl) {
            if (!selectEl || selectEl.dataset.enhanced === '1') return;
            selectEl.dataset.enhanced = '1';

            const wrapper = document.createElement('div');
            const widthClass = selectEl.classList.contains('sm:w-1/2') ? 'sm:w-1/2' : 'w-full';
            wrapper.className = `relative ${widthClass} custom-select-wrap`;
            selectEl.parentNode.insertBefore(wrapper, selectEl);
            wrapper.appendChild(selectEl);

            selectEl.className = 'absolute inset-0 w-full h-full opacity-0 pointer-events-none';
            selectEl.tabIndex = -1;

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'w-full rounded-xl border-2 border-black bg-stone-50 px-5 py-3.5 text-sm text-void focus:border-primary focus:bg-white focus:outline-none transition-all shadow-sm font-body flex items-center justify-between gap-3 text-left';

            const labelSpan = document.createElement('span');
            labelSpan.className = 'truncate';

            const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            chevron.setAttribute('viewBox', '0 0 24 24');
            chevron.setAttribute('fill', 'none');
            chevron.setAttribute('stroke', 'currentColor');
            chevron.setAttribute('stroke-width', '2.5');
            chevron.setAttribute('class', 'w-4 h-4 shrink-0 text-void transition-transform duration-150 custom-select-chevron');
            chevron.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />';

            trigger.appendChild(labelSpan);
            trigger.appendChild(chevron);

            const menu = document.createElement('div');
            menu.className = 'hidden absolute left-0 right-0 top-[calc(100%+6px)] z-50 rounded-xl border-2 border-black bg-white shadow-lg max-h-60 overflow-y-auto py-1 custom-select-menu';
            menu.setAttribute('role', 'listbox');

            wrapper.appendChild(trigger);
            wrapper.appendChild(menu);

            function syncUI() {
                const isDisabled = selectEl.disabled;
                trigger.disabled = isDisabled;
                trigger.classList.toggle('opacity-50', isDisabled);
                trigger.classList.toggle('bg-stone-200', isDisabled);
                trigger.classList.toggle('cursor-not-allowed', isDisabled);
                trigger.classList.toggle('bg-stone-50', !isDisabled);
                trigger.classList.toggle('cursor-pointer', !isDisabled);

                const selectedOpt = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];
                labelSpan.textContent = selectedOpt ? selectedOpt.textContent : '';
                labelSpan.classList.toggle('text-stone-400', !selectEl.value);

                function appendOptionButton(opt, indented = false) {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.setAttribute('role', 'option');
                    const isSelected = opt.value === selectEl.value && opt.value !== '';
                    item.className = `w-full text-left ${indented ? 'pl-6 pr-4' : 'px-4'} py-2.5 text-sm font-body transition-colors ${
                        isSelected
                            ? 'bg-primary text-white font-semibold'
                            : (opt.value === '' ? 'text-stone-400 hover:bg-stone-100' : 'text-void hover:bg-stone-100')
                    }`;
                    item.textContent = opt.textContent;
                    item.addEventListener('click', (ev) => {
                        ev.stopPropagation();
                        selectEl.value = opt.value;
                        menu.classList.add('hidden');
                        chevron.classList.remove('rotate-180');
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    menu.appendChild(item);
                }

                menu.innerHTML = '';
                Array.from(selectEl.children).forEach((child) => {
                    if (child.tagName === 'OPTGROUP') {
                        const groupHeader = document.createElement('div');
                        groupHeader.className = 'px-4 pt-2.5 pb-1 text-[11px] font-headline font-black uppercase tracking-wider text-primary-2 bg-stone-50 border-y border-stone-200 first:border-t-0';
                        groupHeader.textContent = child.label;
                        menu.appendChild(groupHeader);
                        Array.from(child.children).forEach((opt) => {
                            if (opt.tagName === 'OPTION') appendOptionButton(opt, true);
                        });
                    } else if (child.tagName === 'OPTION') {
                        appendOptionButton(child, false);
                    }
                });
            }

            trigger.addEventListener('click', (ev) => {
                ev.stopPropagation();
                if (selectEl.disabled) return;
                const willOpen = menu.classList.contains('hidden');
                closeAllCustomDropdowns(willOpen ? menu : null);
                menu.classList.toggle('hidden', !willOpen);
                chevron.classList.toggle('rotate-180', willOpen);
            });

            selectEl.addEventListener('change', syncUI);

            const observer = new MutationObserver(() => syncUI());
            observer.observe(selectEl, {
                childList: true,
                attributes: true,
                attributeFilter: ['disabled']
            });

            syncUI();
        }

        function openSizeChartModal(src, title) {
            const modal = document.getElementById('size-chart-modal');
            const img = document.getElementById('size-chart-modal-img');
            const titleEl = document.getElementById('size-chart-modal-title');
            const card = document.getElementById('size-chart-modal-card');
            if (!modal || !img || !card) return;

            img.src = src;
            if (titleEl) titleEl.textContent = title || 'Size Chart Kaos';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            });
        }

        function closeSizeChartModal() {
            const modal = document.getElementById('size-chart-modal');
            const card = document.getElementById('size-chart-modal-card');
            if (!modal || !card) return;

            modal.classList.add('opacity-0');
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 220);
        }

        // Initialize on DOMContentLoaded & Submit guard
        document.addEventListener('DOMContentLoaded', function() {
            ['kelas', 'minat_program', 'ukuran_kaos'].forEach((id) => {
                enhanceScrollableSelect(document.getElementById(id));
            });

            document.addEventListener('click', (ev) => {
                if (!ev.target.closest('.custom-select-wrap')) {
                    closeAllCustomDropdowns();
                }
            });

            document.addEventListener('keydown', (ev) => {
                if (ev.key === 'Escape') {
                    closeAllCustomDropdowns();
                    closeSizeChartModal();
                }
            });

            handlePaketPendaftaranChange();

            const kelasSelect = document.getElementById('kelas');
            if (kelasSelect) {
                if (initialKelas) {
                    kelasSelect.value = initialKelas;
                    handleKelasChange(true);
                } else if (initialJenjang) {
                    const fallbackKelasMap = { 'TK': 'TK A', 'SD': 'Kelas 1 SD', 'SMP': 'Kelas 7 SMP', 'SMA': 'Kelas 10 SMA' };
                    if (fallbackKelasMap[initialJenjang]) {
                        kelasSelect.value = fallbackKelasMap[initialJenjang];
                        handleKelasChange(true);
                    }
                } else {
                    handleKelasChange(false);
                }
            }

            const form = document.querySelector('form[action*="daftar"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const programSelect = document.getElementById('minat_program');
                    const programHidden = document.getElementById('minat_program_hidden');
                    const activeProgram = (programHidden && !programHidden.disabled && programHidden.value)
                        ? programHidden.value
                        : (programSelect ? programSelect.value : '');

                    if (!activeProgram) {
                        e.preventDefault();
                        alert('Silakan pilih tingkat kelas dan paket program belajar terlebih dahulu.');
                        return;
                    }

                    if (activeProgram === 'SMA Kelas 12 / UTBK' || activeProgram.startsWith('SMA 12')) {
                        const checkedCount = document.querySelectorAll('.mapel-cb:checked').length;
                        if (checkedCount < 1) {
                            e.preventDefault();
                            alert('Pendaftaran belum dapat dikirim:\nSilakan pilih minimal 1 mata pelajaran Reguler atau UTBK.');
                            document.getElementById('mapel-container')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            return;
                        }
                    } else {
                        const exactCount = getExactMapelRequired(activeProgram);
                        if (exactCount !== null) {
                            const checkedCount = document.querySelectorAll('.mapel-cb:checked').length;
                            if (checkedCount !== exactCount) {
                                e.preventDefault();
                                alert(`Pendaftaran belum dapat dikirim:\nUntuk paket "${activeProgram}", Anda wajib memilih tepat ${exactCount} mata pelajaran.\n\nSaat ini baru terpilih: ${checkedCount} mapel. Mohon lengkapi pilihan mapel terlebih dahulu.`);
                                document.getElementById('mapel-container')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                return;
                            }
                        }
                    }

                    const radioHanya = document.getElementById('paket_hanya_pendaftaran');
                    const radioKaos = document.getElementById('paket_dengan_kaos');
                    if ((!radioHanya || !radioHanya.checked) && (!radioKaos || !radioKaos.checked)) {
                        e.preventDefault();
                        alert('Silakan pilih salah satu opsi biaya pendaftaran (Langkah 5).');
                        return;
                    }

                    if (radioKaos && radioKaos.checked) {
                        const selectUkuran = document.getElementById('ukuran_kaos');
                        if (!selectUkuran || !selectUkuran.value) {
                            e.preventDefault();
                            alert('Silakan pilih ukuran kaos terlebih dahulu.');
                            selectUkuran?.focus();
                            return;
                        }
                    }
                });
            }
        });
    </script>

    <!-- Size Chart Modal (Smooth Rounded Rectangle Pop-out) -->
    <div id="size-chart-modal"
         onclick="if (event.target === this) closeSizeChartModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 backdrop-blur-sm p-4 opacity-0 transition-opacity duration-200">
        <div id="size-chart-modal-card"
             class="relative w-full max-w-lg rounded-3xl border-2 border-black bg-white p-5 shadow-2xl transform scale-95 opacity-0 transition-all duration-200">
            <div class="flex items-center justify-between gap-4 pb-3 mb-3 border-b border-stone-200">
                <h3 id="size-chart-modal-title" class="font-headline font-extrabold text-base text-void">Size Chart Kaos</h3>
                <button type="button"
                        onclick="closeSizeChartModal()"
                        aria-label="Tutup"
                        class="w-8 h-8 rounded-full border-2 border-black bg-stone-100 hover:bg-rose-100 text-void font-black text-sm flex items-center justify-center transition-colors">
                    ✕
                </button>
            </div>
            <div class="rounded-2xl overflow-hidden border border-stone-200 bg-stone-950 flex items-center justify-center">
                <img id="size-chart-modal-img" src="" alt="Size Chart Kaos" class="w-full max-h-[75vh] object-contain">
            </div>
        </div>
    </div>
@endsection
