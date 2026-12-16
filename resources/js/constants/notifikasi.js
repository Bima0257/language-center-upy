import {
    IconAlarm,
    IconAlertTriangle,
    IconBell,
    IconCalendarEvent,
    IconCertificate,
    IconCircleCheck,
    IconCircleX,
    IconEyeCheck,
    IconFileDescription,
    IconMail,
    IconReport,
} from '@tabler/icons-vue';

const ikonPerTipe = {
    pendaftaran_diajukan: IconFileDescription,
    pendaftaran_disetujui: IconCircleCheck,
    pendaftaran_ditolak: IconCircleX,
    pendaftaran_dibatalkan: IconCalendarEvent,
    pendaftaran_hangus: IconAlertTriangle,
    sesi_dihentikan: IconAlertTriangle,
    pelanggaran_melebihi_batas: IconAlertTriangle,
    hasil_ujian_tersedia: IconReport,
    tinjauan_ujian_diperbarui: IconEyeCheck,
    sertifikat_terbit: IconCertificate,
    sertifikat_dicabut: IconCircleX,
    pesan_kontak_baru: IconMail,
    pengingat_ujian: IconAlarm,
};

export function ikonNotifikasi(tipe) {
    return ikonPerTipe[tipe] || IconBell;
}

export function varianIconNotifikasi(tipe) {
    return [
        'sesi_dihentikan',
        'pelanggaran_melebihi_batas',
        'pendaftaran_hangus',
        'pengingat_ujian',
    ].includes(tipe)
        ? 'warning'
        : 'pastel';
}

export function varianBadgeNotifikasi(tipe) {
    if (['sesi_dihentikan', 'pelanggaran_melebihi_batas', 'pendaftaran_hangus'].includes(tipe)) return 'danger';
    if (tipe === 'pengingat_ujian') return 'warning';
    if (tipe.startsWith('pendaftaran_')) return 'pastel-blue';
    if (tipe.startsWith('sertifikat_')) return 'success';

    return 'neutral';
}

export function urlNotifikasiAman(url) {
    if (typeof url !== 'string' || url.trim() === '') {
        return null;
    }

    try {
        const tujuan = new URL(url, window.location.origin);

        if (!['http:', 'https:'].includes(tujuan.protocol)) {
            return null;
        }

        if (tujuan.origin !== window.location.origin) {
            return null;
        }

        return `${tujuan.pathname}${tujuan.search}${tujuan.hash}`;
    } catch {
        return null;
    }
}

export function formatWaktuNotifikasi(value) {
    const tanggal = new Date(value);

    if (Number.isNaN(tanggal.getTime())) return '';

    const selisihDetik = Math.max(
        0,
        Math.floor((Date.now() - tanggal.getTime()) / 1000),
    );

    if (selisihDetik < 60) return 'Baru saja';
    if (selisihDetik < 3600) return `${Math.floor(selisihDetik / 60)} menit lalu`;
    if (selisihDetik < 86400) return `${Math.floor(selisihDetik / 3600)} jam lalu`;

    return tanggal.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
    });
}
