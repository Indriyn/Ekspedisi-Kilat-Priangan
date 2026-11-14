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