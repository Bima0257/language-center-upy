// Jadwal ujian disimpan dalam WIB (APP_TIMEZONE default Asia/Jakarta).
const WIB_OFFSET_MENIT = 7 * 60;

function tanggalSlotWib(slotUjian) {
    const tanggal = String(slotUjian.tanggal || '');

    if (!tanggal.includes('T')) {
        return tanggal.substring(0, 10);
    }

    // Laravel menyerialisasi date cast ke UTC, sehingga tengah malam WIB
    // menjadi hari sebelumnya (mis. 2026-12-09T17:00:00.000000Z).
    // Geser ke WIB agar tanggal kalender yang dipakai tetap benar.
    const instant = new Date(tanggal);

    if (Number.isNaN(instant.getTime())) {
        return tanggal.substring(0, 10);
    }

    const wib = new Date(instant.getTime() + WIB_OFFSET_MENIT * 60 * 1000);
    const bulan = String(wib.getUTCMonth() + 1).padStart(2, '0');
    const hari = String(wib.getUTCDate()).padStart(2, '0');

    return `${wib.getUTCFullYear()}-${bulan}-${hari}`;
}

function waktuSlot(slotUjian, waktu) {
    const tanggal = tanggalSlotWib(slotUjian);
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

export function slotTerisi(slotUjian) {
    return Number(slotUjian.pendaftaran_disetujui_count || 0)
        + Number(slotUjian.pendaftaran_pending_count || 0);
}

export function slotPenuh(slotUjian) {
    return Number(slotUjian.kapasitas_peserta || 0) > 0
        && slotTerisi(slotUjian) >= Number(slotUjian.kapasitas_peserta);
}

export function statusPendaftaranSlot(slotUjian, adaPendaftaranAktifUjian = false) {
    if (slotUjian.pendaftaran_status === 'pending') {
        return { label: 'Menunggu Verifikasi', variant: 'warning' };
    }

    if (slotUjian.pendaftaran_status === 'approved') {
        return { label: 'Terdaftar', variant: 'success' };
    }

    if (slotUjian.pendaftaran_terbuka !== true) {
        return { label: 'Pendaftaran Ditutup', variant: 'warning' };
    }

    const status = slotStatus(slotUjian);

    if (status === 'active') {
        return { label: 'Berlangsung', variant: 'success' };
    }

    if (status === 'past') {
        return { label: 'Selesai', variant: 'neutral' };
    }

    if (slotPenuh(slotUjian)) {
        return { label: 'Kuota Penuh', variant: 'danger' };
    }

    if (adaPendaftaranAktifUjian) {
        return { label: 'Sudah Terdaftar di Ujian Ini', variant: 'warning' };
    }

    return { label: 'Akan Datang', variant: 'pastel-blue' };
}

export function isPendaftaranSlotAktif(status) {
    return ['pending', 'approved'].includes(status);
}

export function bisaDaftarSlot(slotUjian) {
    return slotUjian.pendaftaran_terbuka === true
        && slotStatus(slotUjian) === 'upcoming'
        && !slotPenuh(slotUjian)
        && !isPendaftaranSlotAktif(slotUjian.pendaftaran_status);
}

function batasMasukSlot(slotUjian) {
    return new Date(
        waktuSlot(slotUjian, slotUjian.waktu_mulai || '00:00').getTime()
        + (slotUjian.toleransi_keterlambatan_menit ?? 15) * 60 * 1000,
    );
}

export function statusSesiSlot(slotUjian) {
    if (slotUjian.sesi_aktif_id) return 'active';

    return slotUjian.sesi_terakhir_status || slotUjian.sesi_periode_status || null;
}

export function sesiSudahSelesaiSlot(slotUjian) {
    return ['submitted', 'terminated'].includes(slotUjian.sesi_terakhir_status)
        || ['submitted', 'terminated'].includes(slotUjian.sesi_periode_status);
}

export function sesiLainBerjalanSlot(slotUjian) {
    return !slotUjian.sesi_aktif_id
        && ['pending', 'in_progress'].includes(slotUjian.sesi_periode_status);
}

export function bisaMulaiSlot(slotUjian) {
    return slotStatus(slotUjian) === 'active'
        && new Date() <= batasMasukSlot(slotUjian)
        && slotUjian.pendaftaran_status === 'approved'
        && !slotUjian.sesi_terakhir_id
        && !slotUjian.sesi_periode_id;
}

export function bisaLanjutkanSlot(slotUjian) {
    return Boolean(slotUjian?.sesi_aktif_id);
}

export function slotRelevanUntukPeserta(slotUjian) {
    return slotStatus(slotUjian) !== 'past' || isPendaftaranSlotAktif(slotUjian.pendaftaran_status);
}
