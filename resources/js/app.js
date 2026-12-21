
import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-location-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const button = form.querySelector('button[type="submit"]');
            const originalHtml = button ? button.innerHTML : '';
            const hint = form.closest('.employee-hero')
                ?.querySelector('.location-hint');

            const showHint = (message) => {
                if (hint) {
                    hint.textContent = message;
                    hint.classList.remove('hidden');
                } else {
                    alert(message);
                }
            };

            if (!navigator.geolocation) {
                showHint('Browser tidak mendukung fitur lokasi.');
                return;
            }

            if (button) {
                button.disabled = true;
                button.innerHTML = 'Mengambil lokasi...';
            }

            if (hint) {
                hint.textContent = 'Sedang mengambil koordinat GPS...';
                hint.classList.remove('hidden');
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    form.querySelector('[name="latitude"]').value =
                        position.coords.latitude;

                    form.querySelector('[name="longitude"]').value =
                        position.coords.longitude;

                    HTMLFormElement.prototype.submit.call(form);
                },
                (error) => {
                    const messages = {
                        1: 'Izin lokasi ditolak. Aktifkan izin lokasi browser.',
                        2: 'Lokasi tidak ditemukan. Periksa GPS perangkat.',
                        3: 'Pengambilan lokasi terlalu lama. Coba kembali.'
                    };

                    showHint(messages[error.code] || 'Gagal mengambil lokasi.');

                    if (button) {
                        button.disabled = false;
                        button.innerHTML = originalHtml;
                    }
                },
                {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0
                }
            );
        });
    });
});
