@extends('layouts.app')

@section('title', 'Edit Kurir')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold">Edit Data Kurir</h4>
        <p class="text-muted">
            Perbarui informasi {{ $kurir->user->name }}.
        </p>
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

            <form action="{{ route('admin.kurir.update', $kurir->id) }}"
                  method="POST">

                @csrf
                @method('PUT')

                @include('kurir._form')

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn-primary-custom">
                        Simpan Perubahan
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