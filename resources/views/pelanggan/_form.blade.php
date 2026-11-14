<div class="mb-3">

    <label for="nama_pelanggan" class="form-label">
        Nama Pelanggan
    </label>

    <input
        type="text"
        name="nama_pelanggan"
        id="nama_pelanggan"
        class="form-control @error('nama_pelanggan') is-invalid @enderror"
        value="{{ old('nama_pelanggan', $pelanggan->nama_pelanggan ?? '') }}"
        placeholder="Masukkan nama pelanggan"
        maxlength="100"
        required
    >

    @error('nama_pelanggan')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
    @enderror

</div>

<div class="mb-3">

    <label for="no_telepon" class="form-label">
        Nomor Telepon
    </label>

    <input
        type="tel"
        name="no_telepon"
        id="no_telepon"
        class="form-control @error('no_telepon') is-invalid @enderror"
        value="{{ old('no_telepon', $pelanggan->no_telepon ?? '') }}"
        placeholder="Contoh: 081234567890"
        minlength="10"
        maxlength="15"
        pattern="[0-9]{10,15}"
        inputmode="numeric"
        required
    >

    @error('no_telepon')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
    @enderror

    <small class="text-muted">
        Masukkan 10 sampai 15 digit angka.
    </small>

</div>

<div class="mb-3">

    <label for="alamat" class="form-label">
        Alamat
    </label>

    <textarea
        name="alamat"
        id="alamat"
        rows="4"
        maxlength="500"
        class="form-control @error('alamat') is-invalid @enderror"
        placeholder="Masukkan alamat pelanggan"
        required
    >{{ old('alamat', $pelanggan->alamat ?? '') }}</textarea>

    @error('alamat')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
    @enderror

</div>
