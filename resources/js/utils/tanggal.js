const DATE_ONLY_PATTERN = /^\d{4}-\d{2}-\d{2}$/;
const WIB_OFFSET_MENIT = 7 * 60;

/**
 * Convert an ISO datetime or date-only value into the local date string
 * expected by date inputs (YYYY-MM-DD).
 */
export function toDateInput(value) {
    if (!value) return '';

    if (typeof value === 'string' && DATE_ONLY_PATTERN.test(value)) {
        return value;
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';

    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

/**
 * Format tanggal kalender Indonesia dengan acuan WIB (Asia/Jakarta).
 * Nilai date-cast Laravel diserialisasi sebagai UTC sehingga perlu digeser ke WIB
 * agar tanggal kalender tidak bergeser mengikuti timezone perangkat pengguna.
 */
export function formatTanggalWib(value, options = {}) {
    if (!value) return '-';

    let tanggal;

    if (typeof value === 'string' && DATE_ONLY_PATTERN.test(value)) {
        const [tahun, bulan, hari] = value.split('-').map(Number);
        tanggal = new Date(Date.UTC(tahun, bulan - 1, hari, 12));
    } else {
        const instant = new Date(value);

        if (Number.isNaN(instant.getTime())) return '-';

        tanggal = new Date(instant.getTime() + WIB_OFFSET_MENIT * 60 * 1000);
    }

    return tanggal.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        ...options,
        timeZone: 'UTC',
    });
}
