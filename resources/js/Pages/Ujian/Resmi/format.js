export function formatTanggal(value) {
    return value
        ? new Date(value).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        })
        : '-';
}

export function formatHari(value) {
    return value
        ? new Date(value).toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        })
        : '-';
}

export function formatJam(value) {
    return value ? value.substring(0, 5) : '-';
}
