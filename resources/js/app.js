import 'bootstrap';

/**
 * Widget pemesanan di landing page.
 *
 * Menampilkan tarif dasar kategori terpilih di panel argometer, dan menonaktifkan
 * input jadwal/durasi pada mode yang tidak membutuhkannya agar tidak ikut terkirim.
 */
function initBookingWidget(form) {
    const preview = form.querySelector('#fare-preview');
    const scheduled = form.querySelector('#scheduled_at');
    const days = form.querySelector('#rental_days');
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    function updateFare() {
        if (!preview) return;

        const selected = form.querySelector('input[name="category_id"]:checked');
        const fare = selected ? selected.dataset.fare : '';

        if (!selected) {
            preview.textContent = 'Pilih kategori';
            preview.classList.add('is-empty');
        } else if (fare === '') {
            preview.textContent = 'Belum ditetapkan';
            preview.classList.add('is-empty');
        } else {
            preview.textContent = 'Rp ' + rupiah.format(Number(fare));
            preview.classList.remove('is-empty');
        }
    }

    function updateMode() {
        const mode = form.querySelector('input[name="mode"]:checked')?.value ?? 'now';

        if (scheduled) {
            scheduled.disabled = mode === 'now';
            scheduled.required = mode !== 'now';
        }

        if (days) {
            days.disabled = mode !== 'daily';
            days.required = mode === 'daily';
        }
    }

    form.addEventListener('change', (event) => {
        if (event.target.name === 'category_id') updateFare();
        if (event.target.name === 'mode') updateMode();
    });

    updateFare();
    updateMode();
}

document.querySelectorAll('[data-booking-widget]').forEach(initBookingWidget);
