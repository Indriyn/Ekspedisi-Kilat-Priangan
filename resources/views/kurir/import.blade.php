@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Import CSV Kurir</h4>
        <p class="text-muted mb-0">
            Import data kurir dari file CSV perusahaan.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Import gagal.</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('import_result'))
        @php($hasil = session('import_result'))

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">

                <h6 class="fw-bold mb-3">Hasil Import Kurir</h6>

                <div class="row g-3">

                    <div class="col-md-4">
                        <div class="border rounded p-3">
                            <small>Berhasil dibuat</small>
                            <h4 class="text-success mb-0">
                                {{ $hasil['berhasil'] }}
                            </h4>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="border rounded p-3">
                            <small>Sudah ada / cocok</small>
                            <h4 class="text-warning mb-0">
                                {{ $hasil['sudah_ada'] }}
                            </h4>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="border rounded p-3">
                            <small>Gagal</small>
                            <h4 class="text-danger mb-0">
                                {{ $hasil['gagal'] }}
                            </h4>
                        </div>
                    </div>

                </div>

                @if (!empty($hasil['detail_gagal']))
                    <hr>

                    <h6 class="fw-bold">Detail Data Gagal</h6>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr>
                                    <th>Baris CSV</th>
                                    <th>Alasan</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($hasil['detail_gagal'] as $detail)
                                    <tr>
                                        <td>{{ $detail['baris'] }}</td>
                                        <td>{{ $detail['alasan'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-2">Pilih File CSV</h5>

            <p class="text-muted">
                Kolom wajib pada file CSV adalah kode, nama, dan telepon.
                Akun kurir baru akan dibuat dengan password acak.
            </p>

            <form
                action="{{ route('admin.kurir.import.process') }}"
                method="POST"
                enctype="multipart/form-data"
            >
                @csrf

                <div class="mb-3">
                    <label for="file_csv" class="form-label">
                        File CSV Kurir
                    </label>

                    <input
                        type="file"
                        name="file_csv"
                        id="file_csv"
                        class="form-control"
                        accept=".csv,.txt"
                        required
                    >
                </div>

                <div class="d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-primary-custom"
                    >
                        Import Kurir
                    </button>

                    <a
                        href="{{ route('admin.kurir.index') }}"
                        class="btn btn-outline-secondary"
                    >
                        Kembali
                    </a>

                </div>
            </form>

        </div>
    </div>

</div>
@endsection
