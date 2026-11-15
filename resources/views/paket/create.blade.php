@extends('layouts.app')

@section('title', 'Input Paket')

@section('content')
<div class="container-fluid">

    {{-- Judul halaman --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Input Paket</h4>
        <p class="text-muted mb-0">
            Masukkan informasi pengiriman paket baru.
        </p>
    </div>

    {{-- Informasi --}}
    <div class="alert alert-info">
        Lengkapi data pengirim, penerima, dan informasi paket dengan benar.
    </div>

    @if (session('success_validasi'))
        <div class="alert alert-success">
            {{ session('success_validasi') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Data paket belum valid.</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('admin.paket.validasi') }}"
                method="POST">
            @csrf

                {{-- DATA PENGIRIM --}}
                <h5 class="fw-bold mb-3">Data Pengirim</h5>

                <div class="mb-4">
                    <label for="pelanggan_id" class="form-label">
                        Nama Pengirim
                    </label>

                    <select name="pelanggan_id"
                            id="pelanggan_id"
                            class="form-select"
                            required>

                        <option value="">-- Pilih Pelanggan --</option>

                        @foreach ($pelanggan as $item)
                            <option value="{{ $item->id }}"
                                {{ old('pelanggan_id') == $item->id ? 'selected' : '' }}>
                                {{ $item->nama_pelanggan }} - {{ $item->no_telepon }}
                            </option>
                        @endforeach

                    </select>

                    @error('pelanggan_id')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror

                    <small class="text-muted">
                        Pilih pelanggan yang sudah terdaftar di sistem.
                    </small>
                </div>

                <hr>

                {{-- DATA PENERIMA --}}
                <h5 class="fw-bold mb-3 mt-4">Data Penerima</h5>

                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <label for="nama_penerima" class="form-label">
                            Nama Penerima
                        </label>

                        <input type="text"
                               name="nama_penerima"
                               id="nama_penerima"
                               class="form-control"
                               value="{{ old('nama_penerima') }}"
                               maxlength="100"
                               placeholder="Masukkan nama penerima"
                               required>

                        @error('nama_penerima')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="no_telepon_penerima" class="form-label">
                            Nomor Telepon Penerima
                        </label>

                        <input type="text"
                               name="no_telepon_penerima"
                               id="no_telepon_penerima"
                               class="form-control"
                               value="{{ old('no_telepon_penerima') }}"
                               minlength="10"
                               maxlength="15"
                               placeholder="Masukkan nomor telepon"
                               inputmode="numeric"
                               required>

                        @error('no_telepon_penerima')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="kota_tujuan" class="form-label">
                            Kota Tujuan
                        </label>

                        <input type="text"
                            name="kota_tujuan"
                            id="kota_tujuan"
                            class="form-control"
                            value="{{ old('kota_tujuan') }}"
                            maxlength="100"
                            placeholder="Contoh: Bandung"
                            required>

                        @error('kota_tujuan')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                        <button type="button"
                                id="btn-cek-zona"
                                class="btn btn-primary-custom mt-2">
                            Cek Zona
                        </button>

                        <div id="pesan-zona" class="mt-2"></div>
                    </div>

                    <div class="col-md-6">
                        <label for="zona_id" class="form-label">
                            Zona Pengiriman
                        </label>

                        <select id="zona_id"
                                class="form-select"
                                disabled>

                            <option value="">-- Cek zona terlebih dahulu --</option>

                        </select>

                        <input type="hidden"
                            name="zona_id"
                            id="zona_id_hidden"
                            value="{{ old('zona_id') }}">

                        <input type="hidden"
                            name="zona_manual"
                            id="zona_manual"
                            value="{{ old('zona_manual', '0') }}">
                        
                        <div id="pesan-zona"></div>

                        <small class="text-muted" id="keterangan-zona">
                            Zona akan ditentukan berdasarkan kota tujuan.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="alamat_tujuan" class="form-label">
                            Alamat Tujuan
                        </label>

                        <textarea name="alamat_tujuan"
                                  id="alamat_tujuan"
                                  class="form-control"
                                  rows="3"
                                  maxlength="500"
                                  placeholder="Masukkan alamat lengkap penerima"
                                  required>{{ old('alamat_tujuan') }}</textarea>

                        @error('alamat_tujuan')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                </div>

                <hr>

                {{-- DATA PAKET --}}
                <h5 class="fw-bold mb-3 mt-4">Informasi Paket</h5>

                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <label for="berat_aktual" class="form-label">
                            Berat Paket (Kg)
                        </label>

                        <input type="number"
                               name="berat_aktual"
                               id="berat_aktual"
                               class="form-control"
                               min="0.01"
                               step="0.01"
                               value="{{ old('berat_aktual') }}"
                               placeholder="Contoh: 1.5"
                               required>

                        @error('berat_aktual')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                        <small class="text-muted">
                            Masukkan berat aktual paket dalam kilogram.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="jenis_layanan" class="form-label">
                            Jenis Layanan
                        </label>

                        <select name="jenis_layanan"
                                id="jenis_layanan"
                                class="form-select"
                                required>

                            <option value="">-- Pilih Layanan --</option>
                            <option value="Reguler" {{ old('jenis_layanan') == 'Reguler' ? 'selected' : '' }}>Reguler</option>
                            <option value="Express" {{ old('jenis_layanan') == 'Express' ? 'selected' : '' }}>Express</option>

                        </select>

                        @error('jenis_layanan')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                </div>

                <hr>

                {{-- PEMBAYARAN --}}
                <h5 class="fw-bold mb-3 mt-4">Informasi Pembayaran</h5>

                <div class="mb-3">
                    <label for="is_cod" class="form-label">
                        Jenis Pembayaran
                    </label>

                    <select name="is_cod"
                            id="is_cod"
                            class="form-select"
                            required>

                        <option value="0" {{ old('is_cod', '0') == '0' ? 'selected' : '' }}>Non-COD</option>
                        <option value="1" {{ old('is_cod') == '1' ? 'selected' : '' }}>COD</option>

                    </select>

                    @error('is_cod')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                </div>

                <div class="mb-4">
                    <label for="nilai_cod" class="form-label">
                        Nilai COD (Rupiah)
                    </label>

                    <input type="number"
                           name="nilai_cod"
                           id="nilai_cod"
                           class="form-control"
                           min="1"
                           step="1"
                           value="{{ old('nilai_cod') }}"
                           placeholder="Masukkan nilai COD jika menggunakan COD">

                    @error('nilai_cod')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror

                    <small class="text-muted">
                        Isi jika jenis pembayaran menggunakan COD.
                    </small>
                </div>

                <hr>

                {{-- TOMBOL --}}
                <div class="d-flex flex-wrap gap-2 mt-4">

                    <button type="submit" class="btn btn-primary-custom">
                        Validasi Data Paket
                    </button>

                    <a href="{{ route('admin.dashboard') }}"
                       class="btn btn-outline-secondary">
                        Kembali
                    </a>

                </div>

                <small class="text-muted d-block mt-3">
                    Penyimpanan paket akan diaktifkan setelah fitur validasi,
                    nomor resi, API wilayah, dan perhitungan paket selesai dibuat.
                </small>

            </form>

        </div>
    </div>

</div>
@endsection