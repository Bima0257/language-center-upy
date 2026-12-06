// Jadwal ujian disimpan dalam WIB (APP_TIMEZONE default Asia/Jakarta).
const WIB_OFFSET_MENIT = 7 * 60;

function waktuSlot(slotUjian, waktu) {
    const tanggal = String(slotUjian.tanggal || '').substring(0, 10);
    const [tahun, bulan, hari] = tanggal.split('-').map(Number);
    const [jam, menit] = String(waktu || '00:00').split(':').map(Number);

    return new Date(Date.UTC(tahun, bulan - 1, hari, jam, menit) - WIB_OFFSET_MENIT * 60 * 1000);
}

export function slotStatus(slotUjian) {
    const now = new Date();
    const slotDate = waktuSlot(slotUjian, slotUjian.waktu_mulai || '00:00');
    const endSlot = waktuSlot(slotUjian, slotUjian.waktu_selesai || '23:59');

    if (now >= slotDate && now <= endSlot) return 'active';
    if (now > endSlot) return 'past';

    return 'upcoming';
}

export function slotStatusLabel(slotUjian) {
    return {
        active: 'Berlangsung',
        past: 'Selesai',
        upcoming: 'Akan Datang',
    }[slotStatus(slotUjian)] || '-';
}

export function slotStatusVariant(slotUjian) {
    return {
        active: 'success',
        past: 'neutral',
        upcoming: 'pastel-blue',
    }[slotStatus(slotUjian)] || 'neutral';
}

export function isPendaftaranSlotAktif(status) {
    return ['pending', 'approved'].includes(status);
}

export function bisaDaftarSlot(slotUjian) {
    return slotUjian.pendaftaran_terbuka === true
        && slotStatus(slotUjian) === 'upcoming'
        && !isPendaftaranSlotAktif(slotUjian.pendaftaran_status);
}

function batasMasukSlot(slotUjian) {
    return new Date(
        waktuSlot(slotUjian, slotUjian.waktu_mulai || '00:00').getTime()
        + (slotUjian.toleransi_keterlambatan_menit ?? 15) * 60 * 1000,
    );
}

export function bisaMulaiSlot(slotUjian) {
    return slotStatus(slotUjian) === 'active'
        && new Date() <= batasMasukSlot(slotUjian)
        && slotUjian.pendaftaran_status === 'approved';
}

export function bisaLanjutkanSlot(slotUjian) {
    return Boolean(slotUjian?.sesi_aktif_id);
}

export function slotRelevanUntukPeserta(slotUjian) {
    return slotStatus(slotUjian) !== 'past' || isPendaftaranSlotAktif(slotUjian.pendaftaran_status);
}
