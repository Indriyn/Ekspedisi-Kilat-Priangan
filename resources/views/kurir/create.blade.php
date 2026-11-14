@extends('layouts.app')

@section('title', 'Tambah Kurir')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold">Tambah Kurir</h4>
        <p class="text-muted">Masukkan informasi kurir baru.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.kurir.store') }}"
                  method="POST">

                @csrf

                @include('kurir._form')

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary-custom">
                        Simpan
                    </button>

                    <a href="{{ route('admin.kurir.index') }}"
                       class="btn btn-outline-secondary">
                        Kembali
                    </a>
                </div>

            </form>

        </div>
    </div>
</div>
@endsection