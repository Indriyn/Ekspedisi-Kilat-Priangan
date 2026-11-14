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
