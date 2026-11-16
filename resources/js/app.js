document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.sidebar');
    const toggleButton = document.querySelector('.sidebar-toggle');

    if (!sidebar || !toggleButton) {
        return;
    }

    toggleButton.addEventListener('click', function (event) {
        event.stopPropagation();

        sidebar.classList.toggle('show');
    });

    document.addEventListener('click', function (event) {
        if (window.innerWidth > 991) {
            return;
        }

        const clickedInsideSidebar = sidebar.contains(event.target);
        const clickedToggle = toggleButton.contains(event.target);

        if (!clickedInsideSidebar && !clickedToggle) {
            sidebar.classList.remove('show');
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 991) {
            sidebar.classList.remove('show');
        }
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const pilihanPembayaran = document.getElementById('is_cod');
    const kolomNilaiCod = document.getElementById('nilai_cod');

    if (!pilihanPembayaran || !kolomNilaiCod) return;

    function aturKolomCod() {
        const menggunakanCod = pilihanPembayaran.value === '1';

        kolomNilaiCod.disabled = !menggunakanCod;
        kolomNilaiCod.required = menggunakanCod;

        const pembungkus = kolomNilaiCod.closest('.mb-4');

        if (pembungkus) {
            pembungkus.style.display = menggunakanCod ? 'block' : 'none';
        }

        if (!menggunakanCod) {
            kolomNilaiCod.value = '';
        }
    }

    pilihanPembayaran.addEventListener('change', aturKolomCod);

    aturKolomCod();
});


document.addEventListener('DOMContentLoaded', function () {
    const tombolCekZona = document.getElementById('btn-cek-zona');
    const inputKota = document.getElementById('kota_tujuan');
    const pilihanZona = document.getElementById('zona_id');
    const zonaHidden = document.getElementById('zona_id_hidden');
    const inputZonaManual = document.getElementById('zona_manual');
    const pesanZona = document.getElementById('pesan-zona');
    const keteranganZona = document.getElementById('keterangan-zona');

    if (
        !tombolCekZona ||
        !inputKota ||
        !pilihanZona ||
        !zonaHidden ||
        !inputZonaManual ||
        !pesanZona
    ) {
        return;
    }

    // Mengosongkan pilihan zona ketika kota diubah.
    inputKota.addEventListener('input', function () {
        pilihanZona.innerHTML =
            '<option value="">-- Cek zona terlebih dahulu --</option>';

        pilihanZona.disabled = true;
        inputZonaManual.value = '0';
        zonaHidden.value = '';

        pesanZona.innerHTML = '';

        if (keteranganZona) {
            keteranganZona.textContent =
                'Zona akan ditentukan berdasarkan kota tujuan.';
        }
    });

    // Memeriksa kota tujuan melalui Laravel.
    tombolCekZona.addEventListener('click', async function () {
        const kota = inputKota.value.trim();

        if (!kota) {
            pesanZona.innerHTML =
                '<div class="alert alert-danger">Kota tujuan wajib diisi.</div>';

            inputKota.focus();
            return;
        }

        tombolCekZona.disabled = true;
        tombolCekZona.textContent = 'Memeriksa...';

        pesanZona.innerHTML = '';
        zonaHidden.value = '';
        inputZonaManual.value = '0';

        pilihanZona.innerHTML =
            '<option value="">Sedang memeriksa zona...</option>';

        pilihanZona.disabled = true;

        try {
            const csrfToken = document.querySelector(
                'meta[name="csrf-token"]'
            );

            if (!csrfToken) {
                throw new Error('Token keamanan tidak ditemukan.');
            }

            const response = await fetch('/admin/paket/cek-zona', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken.content
                },
                body: JSON.stringify({
                    kota_tujuan: kota
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message || 'Gagal memeriksa zona.'
                );
            }

            pilihanZona.innerHTML =
                '<option value="">-- Pilih Zona --</option>';

            if (data.zona_manual === false) {
                // Zona berhasil ditemukan oleh API.
                const option = document.createElement('option');

                option.value = data.zona_id;
                option.textContent =
                    data.nama_zona + ' - ' + (data.keterangan || '');

                option.selected = true;

                pilihanZona.appendChild(option);
                pilihanZona.disabled = true;

                // ID zona otomatis harus dikirim melalui hidden input.
                zonaHidden.value = data.zona_id;
                inputZonaManual.value = '0';

                pesanZona.innerHTML =
                    '<div class="alert alert-success">' +
                    data.message +
                    '</div>';

                if (keteranganZona) {
                    keteranganZona.textContent =
                        'Zona ditentukan otomatis oleh API perusahaan.';
                }

            } else {
                // API gagal atau kota tidak ditemukan.
                data.pilihan_zona.forEach(function (zona) {
                    const option = document.createElement('option');

                    option.value = zona.id;
                    option.textContent =
                        zona.nama_zona + ' - ' + (zona.keterangan || '');

                    pilihanZona.appendChild(option);
                });

                pilihanZona.disabled = false;

                zonaHidden.value = '';
                inputZonaManual.value = '1';

                pesanZona.innerHTML =
                    '<div class="alert alert-warning">' +
                    data.message +
                    '</div>';

                if (keteranganZona) {
                    keteranganZona.textContent =
                        'Pilih zona secara manual karena layanan tidak dapat menentukan zona.';
                }
            }

        } catch (error) {
            pilihanZona.innerHTML =
                '<option value="">-- Gagal memeriksa zona --</option>';

            pilihanZona.disabled = true;

            zonaHidden.value = '';
            inputZonaManual.value = '0';

            pesanZona.innerHTML =
                '<div class="alert alert-danger">' +
                'Terjadi kesalahan saat memeriksa zona. Silakan coba lagi.' +
                '</div>';

            if (keteranganZona) {
                keteranganZona.textContent =
                    'Silakan periksa kembali kota tujuan.';
            }

        } finally {
            tombolCekZona.disabled = false;
            tombolCekZona.textContent = 'Cek Zona';
        }
    });

    // Menyimpan ID zona ketika Admin memilih zona secara manual.
    pilihanZona.addEventListener('change', function () {
        if (inputZonaManual.value === '1') {
            zonaHidden.value = pilihanZona.value;
        }
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector(
        'form[action*="paket/validasi"]'
    );

    if (!form) return;

    // Cari hasil perhitungan jika tersedia.
    const hasil = document.getElementById('hasil-perhitungan');

    // Cari tombol hitung.
    const tombolHitung = form.querySelector(
        'button[name="aksi"][value="hitung"]'
    );

    // Jika hasil perhitungan tersedia, pantau perubahan input.
    if (hasil) {
        form.querySelectorAll(
            'input:not([type="hidden"]):not([type="submit"]), select, textarea'
        ).forEach(function (input) {
            input.addEventListener('input', hapusHasilLama);
            input.addEventListener('change', hapusHasilLama);
        });
    }

    // Hapus hasil perhitungan lama.
    function hapusHasilLama() {
        const hasilSaatIni = document.getElementById('hasil-perhitungan');

        if (hasilSaatIni) {
            hasilSaatIni.remove();
        }
    }

    // Pastikan tombol hitung mengirim aksi hitung.
    if (tombolHitung) {
        tombolHitung.addEventListener('click', function () {
            this.value = 'hitung';
        });
    }
});