@extends('layouts.admin')

@section('page_title', 'Tambah Spesies Baru')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.species.index') }}" class="text-xs font-semibold text-aquatic-teal hover:underline">
        &larr; Kembali ke Daftar Spesies
    </a>
</div>

<form method="POST" action="{{ route('admin.species.store') }}" enctype="multipart/form-data">
    @csrf
    @include('admin.species._form')
</form>
@endsection
