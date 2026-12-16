import { formatTanggalWib } from '@/utils/tanggal';

export function formatTanggal(value) {
    return formatTanggalWib(value);
}

export function formatHari(value) {
    return formatTanggalWib(value, { weekday: 'long' });
}

export function formatJam(value) {
    return value ? value.substring(0, 5) : '-';
}
