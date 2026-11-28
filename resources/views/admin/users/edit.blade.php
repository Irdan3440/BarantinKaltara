@extends('layouts.admin')

@section('page_title', 'Edit Akun: ' . $user->name)

@section('content')
<div class="max-w-xl">
    <div class="mb-4">
        <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-aquatic-teal hover:underline">&larr; Kembali ke Daftar Petugas</a>
    </div>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NIP (Opsional)</label>
                <input type="text" name="nip" value="{{ old('nip', $user->nip) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Role *</label>
                <select name="role" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal outline-none">
                    <option value="petugas" @selected(old('role', $user->role) === 'petugas')>Petugas Lapangan</option>
                    <option value="superadmin" @selected(old('role', $user->role) === 'superadmin')>Superadmin</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Dinas *</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" minlength="8" placeholder="Kosongkan jika tetap"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" minlength="8"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
            </div>
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-deep-sea hover:bg-aquatic-teal text-white font-heading font-bold text-sm transition">
            Perbarui Akun Petugas
        </button>
    </form>
</div>
@endsection
