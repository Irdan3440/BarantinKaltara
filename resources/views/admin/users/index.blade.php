@extends('layouts.admin')

@section('page_title', 'Manajemen Akun Petugas & Admin')

@section('content')
<div class="flex items-center justify-between gap-4 mb-6">
    <p class="text-sm text-slate-600">Kelola akun petugas karantina dan hak akses panel operasional.</p>
    <a href="{{ route('admin.users.create') }}"
       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-deep-sea hover:bg-aquatic-teal text-white text-sm font-semibold transition shadow-sm shrink-0">
        <span>+ Tambah Petugas</span>
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Nama</th>
                    <th class="px-5 py-3.5">NIP</th>
                    <th class="px-5 py-3.5">Email</th>
                    <th class="px-5 py-3.5">Role</th>
                    <th class="px-5 py-3.5">Total Log</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5 font-bold text-deep-sea">{{ $user->name }}</td>
                        <td class="px-5 py-3.5 text-slate-600 font-mono text-xs">{{ $user->nip ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $user->email }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $user->isSuperAdmin() ? 'bg-amber-100 text-amber-800' : 'bg-teal-50 text-aquatic-teal' }}">
                                {{ strtoupper($user->role) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $user->monitoring_logs_count }}</td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-xs font-semibold text-aquatic-teal hover:underline">Edit</a>
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                      onsubmit="return confirm('Hapus akun {{ $user->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="px-5 py-4 border-t border-slate-200">{{ $users->links() }}</div>
    @endif
</div>
@endsection
