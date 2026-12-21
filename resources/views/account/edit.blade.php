@extends('layouts.app')

@section('title', 'Pengaturan Akun')

@section('content')
<div class="max-w-3xl">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Pengaturan Akun</h2>
        <p class="text-sm text-slate-600 mt-1">Kelola keamanan akun dan ubah password awal yang diberikan oleh Admin atau HRD.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 md:p-6 mb-5">
        <h3 class="font-bold text-slate-900">Informasi Akun</h3>
        <div class="grid sm:grid-cols-2 gap-4 mt-4">
            <div>
                <div class="text-xs text-slate-500 mb-1">Nama</div>
                <div class="font-semibold text-slate-800">{{ auth()->user()->name }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500 mb-1">Email</div>
                <div class="font-semibold text-slate-800">{{ auth()->user()->email }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500 mb-1">NIK / Kode Karyawan</div>
                <div class="font-semibold text-slate-800">{{ auth()->user()->employee_code }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500 mb-1">Role</div>
                <div class="font-semibold text-slate-800">{{ ucfirst(auth()->user()->role) }}</div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 md:p-6">
        <h3 class="font-bold text-slate-900">Ubah Password</h3>
        <p class="text-xs text-slate-500 mt-1 mb-5">Gunakan password yang kuat dan jangan membagikannya kepada orang lain.</p>

        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4 max-w-xl">
            @csrf
            @method('PUT')

            <label class="block text-sm font-semibold text-slate-700">
                Password saat ini
                <input type="password" name="current_password" required autocomplete="current-password"
                    class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900">
            </label>

            <label class="block text-sm font-semibold text-slate-700">
                Password baru
                <input type="password" name="password" required minlength="8" autocomplete="new-password"
                    class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900">
                <span class="block text-xs font-normal text-slate-500 mt-1">Minimal 8 karakter.</span>
            </label>

            <label class="block text-sm font-semibold text-slate-700">
                Konfirmasi password baru
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                    class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900">
            </label>

            <button type="submit" class="rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-3">
                Simpan Password Baru
            </button>
        </form>
    </div>
</div>
@endsection
