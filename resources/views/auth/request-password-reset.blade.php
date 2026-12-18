@extends('layouts.auth-simple')

@section('title', 'Ajukan Ubah Password — Pelita Ilmu Bimbel')
@section('heading', 'Ajukan Ubah Password')
@section('subheading', 'Masukkan email akun Tentor / Admin Anda. Pengajuan akan diteruskan ke Admin untuk menerbitkan link ubah password.')

@section('content')
    @if(session('status'))
        <div class="rounded-lg border border-teal-200 bg-teal-50 p-3.5 text-xs font-medium text-teal-900 leading-relaxed">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-xs font-medium text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.request-change.submit') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium leading-6 text-slate-950 mb-2">
                Alamat email <sup class="text-rose-600 font-medium">*</sup>
            </label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   placeholder="contoh: tentor@pelitailmu.id"
                   class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm leading-6 text-slate-950 shadow-sm ring-1 ring-inset ring-slate-950/10 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#009688]">
        </div>

        <x-turnstile />

        <button type="submit"
                class="flex w-full justify-center rounded-lg bg-[#00887a] hover:bg-[#007769] px-3 py-2 text-sm font-semibold leading-6 text-white shadow-sm transition-colors cursor-pointer">
            Kirim Pengajuan ke Admin
        </button>
    </form>
@endsection
