@extends('layouts.auth-simple')

@section('title', 'Atur Password Baru — Pelita Ilmu Bimbel')
@section('heading', 'Atur Password Baru')

@if($isValid && $resetRequest?->user)
    @section('subheading')
        Akun: <strong class="font-semibold text-slate-700">{{ $resetRequest->user->name }}</strong> ({{ $resetRequest->user->email }})
    @endsection
@endif

@section('content')
    @if(! $isValid)
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-xs font-medium text-rose-700 leading-relaxed">
            Link ubah password ini tidak valid, sudah digunakan, atau telah kedaluwarsa. Silakan ajukan permohonan baru melalui halaman Ajukan Ubah Password.
        </div>
        <a href="{{ route('password.request-change') }}"
           class="flex w-full justify-center rounded-lg bg-[#00887a] hover:bg-[#007769] px-3 py-2 text-sm font-semibold leading-6 text-white shadow-sm transition-colors">
            Ajukan Ulang Ubah Password
        </a>
    @else
        @if($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-xs font-medium text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.reset-token.submit', ['token' => $token]) }}" class="space-y-5">
            @csrf
            <div>
                <label for="password" class="block text-sm font-medium leading-6 text-slate-950 mb-2">
                    Password Baru (min. 8 karakter) <sup class="text-rose-600 font-medium">*</sup>
                </label>
                <input id="password"
                       name="password"
                       type="password"
                       required
                       minlength="8"
                       autofocus
                       class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm leading-6 text-slate-950 shadow-sm ring-1 ring-inset ring-slate-950/10 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#009688]">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium leading-6 text-slate-950 mb-2">
                    Konfirmasi Password Baru <sup class="text-rose-600 font-medium">*</sup>
                </label>
                <input id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       required
                       minlength="8"
                       class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm leading-6 text-slate-950 shadow-sm ring-1 ring-inset ring-slate-950/10 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#009688]">
            </div>

            <x-turnstile />

            <button type="submit"
                    class="flex w-full justify-center rounded-lg bg-[#00887a] hover:bg-[#007769] px-3 py-2 text-sm font-semibold leading-6 text-white shadow-sm transition-colors cursor-pointer">
                Simpan Password Baru
            </button>
        </form>
    @endif
@endsection
