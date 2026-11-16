@extends('layouts.app')

@section('title', 'Tambah Tarif')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Perbarui Tarif Pengiriman</h4>
        <p class="text-muted mb-0">
            Tambahkan tarif baru. Tarif sebelumnya akan tetap tersimpan
            sebagai riwayat dan tidak mengubah biaya paket yang sudah dibuat.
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

            <form action="{{ route('manajer.tarif.store') }}"
                  method="POST">

                @csrf

                <div class="mb-3">
                    <label class="form-label">
                        Zona Pengiriman
                    </label>

                    <select name="zona_id"
                            class="form-select"
                            required>

                        <option value="">-- Pilih Zona --</option>

                        @foreach ($zona as $item)
                            <option value="{{ $item->id }}"
                                {{ old('zona_id') == $item->id ? 'selected' : '' }}>
                                {{ $item->nama_zona }} - {{ $item->keterangan }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        Tarif per Kg (Rupiah)
                    </label>

                    <input type="number"
                           name="harga_per_kg"
                           class="form-control"
                           min="1"
                           step="1"
                           value="{{ old('harga_per_kg') }}"
                           placeholder="Contoh: 8000"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        Tanggal Mulai Berlaku
                    </label>

                    <input type="date"
                           name="berlaku_mulai"
                           class="form-control"
                           min="{{ now()->toDateString() }}"
                           value="{{ old('berlaku_mulai', now()->toDateString()) }}"
                           required>

                    <small class="text-muted">
                        Tarif lama akan berakhir satu hari sebelum tanggal ini.
                    </small>
                </div>

                <div class="d-flex gap-2 mt-4">

                    <button type="submit"
                            class="btn btn-primary-custom">
                        Simpan Tarif
                    </button>

                    <a href="{{ route('manajer.tarif.index') }}"
                       class="btn btn-outline-secondary">
                        Kembali
                    </a>

                </div>

            </form>

        </div>
    </div>

</div>
@endsection