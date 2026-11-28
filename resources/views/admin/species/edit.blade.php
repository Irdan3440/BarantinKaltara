@extends('layouts.admin')

@section('page_title', 'Edit Spesies: ' . $species->local_name)

@section('content')
<div class="mb-4 flex items-center justify-between">
    <a href="{{ route('admin.species.index') }}" class="text-xs font-semibold text-aquatic-teal hover:underline">
        &larr; Kembali ke Daftar Spesies
    </a>
    <a href="{{ route('public.species.show', $species->slug) }}" target="_blank"
       class="text-xs font-semibold text-deep-sea hover:underline">
        Lihat Halaman Publik &rarr;
    </a>
</div>

<form method="POST" action="{{ route('admin.species.update', $species) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('admin.species._form', ['species' => $species])
</form>
@endsection
