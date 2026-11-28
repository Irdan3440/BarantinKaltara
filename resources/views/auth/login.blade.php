@extends('layouts.public')

@section('title', 'Login Petugas Karantina — Barantin Aquarium')

@section('content')
<div class="min-h-[calc(100vh-12rem)] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-deep-sea px-6 py-6 text-white">
            <p class="text-xs uppercase tracking-wider text-inst-gold font-semibold">Portal Internal</p>
            <h1 class="font-heading text-2xl font-bold mt-1">Masuk Sistem Karantina</h1>
            <p class="text-sm text-slate-300 mt-1">Gunakan Email dinas atau NIP Anda untuk mengakses panel operasional.</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="p-6 space-y-5">
            @csrf

            <div>
                <label for="login" class="block text-sm font-semibold text-slate-700 mb-1.5">Email atau NIP</label>
                <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus
                       placeholder="admin@barantin.go.id atau 198501012010011001"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-aquatic-teal focus:ring-2 focus:ring-aquatic-teal/20 outline-none transition">
                @error('login')
                    <p class="text-xs text-red-600 mt-1.5 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                <input type="password" id="password" name="password" required
                       placeholder="••••••••"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-aquatic-teal focus:ring-2 focus:ring-aquatic-teal/20 outline-none transition">
                @error('password')
                    <p class="text-xs text-red-600 mt-1.5 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-aquatic-teal focus:ring-aquatic-teal">
                    <span>Ingat sesi saya</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-deep-sea hover:bg-aquatic-teal text-white font-heading font-semibold text-sm transition shadow-sm">
                Masuk ke Panel Operasional
            </button>
        </form>
    </div>
</div>
@endsection
