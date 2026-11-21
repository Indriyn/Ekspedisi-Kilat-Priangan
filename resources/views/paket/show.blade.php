@extends('layouts.app')

@section('content')

<div class="container-fluid">

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Gagal memproses permintaan!</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>
        </div>
    @endif

    {{-- JUDUL HALAMAN --}}
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h4 class="fw-bold mb-1">Detail Paket</h4>
            <p class="text-muted mb-0">
                Informasi lengkap paket pengiriman.
            </p>
        </div>

        <a href="{{ route('admin.paket.index') }}"
            class="btn btn-outline-secondary">
            Kembali
        </a>

    </div>

    {{-- INFORMASI UTAMA --}}
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white">
            <strong>Informasi Pengiriman</strong>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">
                    <small class="text-muted">Nomor Resi</small>
                    <div class="fw-semibold">
                        {{ $paket->nomor_resi }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Status Paket</small>
                    <div class="fw-semibold">
                        {{ $paket->status_paket }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Tanggal Masuk</small>
                    <div>
                        {{ \Carbon\Carbon::parse($paket->tanggal_masuk)->format('d-m-Y') }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Jenis Layanan</small>
                    <div>
                        {{ $paket->jenis_layanan }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Kota Tujuan</small>
                    <div>
                        {{ $paket->kota_tujuan }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Zona Pengiriman</small>
                    <div>
                        {{ $paket->zona->nama_zona ?? 'Belum ditentukan' }}

                        @if ($paket->zona_manual)
                            <span class="badge bg-warning text-dark">
                                Zona Manual
                            </span>
                        @endif
                    </div>
                </div>

                @if ($paket->perlu_verifikasi)
                    <div class="col-12">
                        <div class="alert alert-warning mb-0">
                            <strong>Perlu Verifikasi</strong>
                            <p class="mb-0">
                                Data paket historis belum lengkap. Periksa kembali berat
                                dan zona pengiriman sebelum menggunakan data biaya.
                            </p>
                        </div>
                    </div>
                @endif

            </div>

        </div>
    </div>

    {{-- FORM PERUBAHAN STATUS PAKET --}}
    @if (
        $paket->status_paket === 'Diterima' ||
        (
            $paket->status_paket === 'Gagal Kirim' &&
            $paket->jumlah_gagal >= 2
        )
    )
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <strong>Pengelolaan Status Paket</strong>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.paket.update-status', $paket->id) }}"
                    method="POST">
                    @csrf
                    @method('PATCH')

                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">
                                Status Selanjutnya
                            </label>

                            @if ($paket->status_paket === 'Diterima')
                                <input type="hidden" name="status_paket" value="Transit">
                                <input type="text" class="form-control" value="Transit" readonly>
                            @else
                                <input type="hidden" name="status_paket" value="Retur">
                                <input type="text" class="form-control" value="Retur" readonly>
                            @endif
                        </div>

                        <div class="col-md-7">
                            <label for="catatan" class="form-label fw-semibold">
                                Catatan
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                name="catatan"
                                id="catatan"
                                class="form-control"
                                maxlength="500"
                                placeholder="Masukkan alasan perubahan status"
                                required>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary-custom">
                                Simpan Perubahan Status
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- INFORMASI PENGIRIM DAN PENERIMA --}}
    <div class="row g-4 mb-4">

        <div class="col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white">
                    <strong>Data Pengirim</strong>
                </div>

                <div class="card-body">

                    <p class="mb-2">
                        <small class="text-muted">Nama Pengirim</small><br>
                        {{ $paket->pelanggan->nama_pelanggan ?? '-' }}
                    </p>

                    <p class="mb-2">
                        <small class="text-muted">Nomor Telepon</small><br>
                        {{ $paket->pelanggan->no_telepon ?? '-' }}
                    </p>

                    <p class="mb-0">
                        <small class="text-muted">Alamat</small><br>
                        {{ $paket->pelanggan->alamat ?? '-' }}
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white">
                    <strong>Data Penerima</strong>
                </div>

                <div class="card-body">

                    <p class="mb-2">
                        <small class="text-muted">Nama Penerima</small><br>
                        {{ $paket->nama_penerima }}
                    </p>

                    <p class="mb-2">
                        <small class="text-muted">Nomor Telepon</small><br>
                        {{ $paket->no_telepon_penerima }}
                    </p>

                    <p class="mb-0">
                        <small class="text-muted">Alamat Tujuan</small><br>
                        {{ $paket->alamat_tujuan ?? 'Belum tersedia' }}
                    </p>

                </div>

            </div>

        </div>

    </div>

    {{-- RINCIAN BIAYA --}}
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white">
            <strong>Rincian Paket dan Biaya</strong>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-4">
                    <small class="text-muted">Berat Aktual</small>
                    <div>
                        {{ $paket->berat_aktual !== null
                            ? number_format((float) $paket->berat_aktual, 2, ',', '.') . ' kg'
                            : 'Belum diketahui' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Berat Tagih</small>
                    <div>
                        {{ $paket->berat_tagih !== null
                            ? number_format((float) $paket->berat_tagih, 2, ',', '.') . ' kg'
                            : 'Belum diketahui' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Tarif per Kg</small>
                    <div>
                        {{ $paket->tarif_per_kg_snapshot !== null
                            ? 'Rp' . number_format($paket->tarif_per_kg_snapshot, 0, ',', '.')
                            : 'Belum dihitung' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Ongkir</small>
                    <div>
                        {{ $paket->ongkir !== null
                            ? 'Rp' . number_format($paket->ongkir, 0, ',', '.')
                            : 'Belum dihitung' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Nilai COD</small>
                    <div>
                        Rp{{ number_format($paket->nilai_cod ?? 0, 0, ',', '.') }}
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Biaya COD</small>
                    <div>
                        Rp{{ number_format($paket->biaya_cod ?? 0, 0, ',', '.') }}
                    </div>
                </div>

            </div>

        </div>
    </div>

    {{-- RIWAYAT STATUS --}}
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white">
            <strong>Riwayat Status Paket</strong>
        </div>

        <div class="card-body">

            @forelse ($paket->riwayatStatus as $riwayat)

                <div class="border-start border-3 ps-3 pb-3 mb-3">

                    <strong>{{ $riwayat->status }}</strong>

                    <div class="text-muted small">
                        {{ $riwayat->created_at
                            ? $riwayat->created_at->format('d-m-Y H:i')
                            : '-' }}
                    </div>

                    @if ($riwayat->catatan)
                        <div class="mt-1">
                            {{ $riwayat->catatan }}
                        </div>
                    @endif

                </div>

            @empty

                <p class="text-muted mb-0">
                    Belum ada riwayat status paket.
                </p>

            @endforelse

        </div>
    </div>

    {{-- FORM PENUGASAN KURIR --}}
    @if (
        in_array($paket->status_paket, ['Transit', 'Gagal Kirim']) &&
        ($paket->status_paket !== 'Gagal Kirim' || $paket->jumlah_gagal == 1) &&
        !$paket->penugasan->contains(function ($item) {
            return $item->tanggal_selesai === null;
        })
    )

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <strong>
                    {{ $paket->status_paket === 'Gagal Kirim'
                        ? 'Penugasan Ulang Kurir'
                        : 'Penugasan Kurir' }}
                </strong>
            </div>

            <div class="card-body">

                <form action="{{ route('admin.paket.assign-kurir', $paket->id) }}"
                    method="POST">

                    @csrf

                    <div class="row g-3 align-items-end">

                        <div class="col-md-8">

                            <label for="kurir_id" class="form-label fw-semibold">
                                Pilih Kurir
                            </label>

                            <select name="kurir_id"
                                id="kurir_id"
                                class="form-select @error('kurir_id') is-invalid @enderror"
                                required>

                                <option value="">-- Pilih Kurir --</option>

                                @foreach ($kurir as $item)
                                    <option value="{{ $item->id }}"
                                        {{ old('kurir_id') == $item->id ? 'selected' : '' }}>
                                        {{ $item->user->name }}
                                        ({{ $item->kode_kurir }})
                                    </option>
                                @endforeach

                            </select>

                            @error('kurir_id')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror

                            @if ($kurir->isEmpty())
                                <small class="text-muted">
                                    Tidak ada kurir aktif dengan kapasitas penugasan yang tersedia.
                                </small>
                            @endif

                        </div>

                        <div class="col-md-4">

                            <button type="submit" class="btn btn-primary-custom w-100">
                                {{ $paket->status_paket === 'Gagal Kirim'
                                    ? 'Tugaskan Ulang Kurir'
                                    : 'Tugaskan Kurir' }}
                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    @endif

    {{-- INFORMASI PENUGASAN --}}
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white">
            <strong>Riwayat Penugasan Kurir</strong>
        </div>

        <div class="card-body">

            @forelse ($paket->penugasan as $penugasan)

                <div class="border-bottom pb-3 mb-3">

                    <strong>
                        {{ $penugasan->kurir->user->name ?? 'Kurir tidak tersedia' }}
                    </strong>

                    <div class="text-muted small">
                        Kode Kurir:
                        {{ $penugasan->kurir->kode_kurir ?? '-' }}
                    </div>

                    <div class="text-muted small">
                        Tanggal Penugasan:
                        {{ $penugasan->tanggal_penugasan
                            ? \Carbon\Carbon::parse($penugasan->tanggal_penugasan)->format('d-m-Y')
                            : '-' }}
                    </div>

                    <div class="text-muted small">
                        Ditugaskan Oleh:
                        {{ $penugasan->admin->name ?? 'Admin tidak tersedia' }}
                    </div>

                    <div class="text-muted small">
                        Tanggal Selesai:
                        {{ $penugasan->tanggal_selesai
                            ? \Carbon\Carbon::parse($penugasan->tanggal_selesai)->format('d-m-Y')
                            : 'Masih berlangsung' }}
                    </div>

                </div>

            @empty

                <p class="text-muted mb-0">
                    Paket belum memiliki penugasan kurir.
                </p>

            @endforelse

        </div>
    </div>

</div>

@endsection
