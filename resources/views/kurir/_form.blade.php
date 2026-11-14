<div class="mb-3">
    <label class="form-label">Nama Kurir</label>

    <input type="text"
           name="nama"
           class="form-control"
           value="{{ old('nama', $kurir->user->name ?? '') }}"
           placeholder="Masukkan nama kurir"
           required>
</div>

<div class="mb-3">
    <label class="form-label">Kode Kurir</label>

    <input type="text"
           name="kode_kurir"
           class="form-control"
           value="{{ old('kode_kurir', $kurir->kode_kurir ?? '') }}"
           placeholder="Contoh: KUR-01"
           required>

    <small class="text-muted">
        Kode kurir digunakan sebagai username untuk login aplikasi kurir.
    </small>
</div>

<div class="mb-3">
    <label class="form-label">Nomor Telepon</label>

    <input type="text"
           name="no_telepon"
           class="form-control"
           value="{{ old('no_telepon', $kurir->no_telepon ?? '') }}"
           placeholder="Masukkan nomor telepon"
           inputmode="numeric"
           required>
</div>

<div class="mb-3">
    <label class="form-label">Alamat</label>

    <textarea name="alamat"
              class="form-control"
              rows="3"
              placeholder="Masukkan alamat kurir"
              required>{{ old('alamat', $kurir->alamat ?? '') }}</textarea>
</div>

@if (!isset($kurir))
    <div class="mb-3">
        <label class="form-label">Password Awal</label>

        <input type="password"
               name="password"
               class="form-control"
               minlength="8"
               placeholder="Minimal 8 karakter"
               required>

        <small class="text-muted">
            Kurir wajib mengganti password saat login pertama kali.
        </small>
    </div>
@endif