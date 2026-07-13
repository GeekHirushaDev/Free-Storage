    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            const modeToggle = document.getElementById('modeToggle');
            const body = document.body;
            const currentMode = localStorage.getItem('theme') || 'light';
            body.classList.remove('light-mode', 'dark-mode');
            body.classList.add(`${currentMode}-mode`);
            if (modeToggle) {
                modeToggle.innerHTML = currentMode === 'light'
                    ? '<i class="bi bi-moon-stars-fill"></i>'
                    : '<i class="bi bi-sun-fill"></i>';

                modeToggle.addEventListener('click', () => {
                    const isLight = body.classList.contains('light-mode');
                    body.classList.toggle('light-mode', !isLight);
                    body.classList.toggle('dark-mode', isLight);
                    localStorage.setItem('theme', isLight ? 'dark' : 'light');
                    modeToggle.innerHTML = isLight
                        ? '<i class="bi bi-sun-fill"></i>'
                        : '<i class="bi bi-moon-stars-fill"></i>';
                });
            }
        })();
    </script>
</body>
</html>
