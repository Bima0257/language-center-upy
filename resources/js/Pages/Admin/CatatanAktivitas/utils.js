const LABEL_AKTIVITAS = {
    exam_started: 'Memulai ujian',
    exam_submitted: 'Menyelesaikan ujian',
    session_terminated: 'Menghentikan sesi ujian',
    section_created: 'Menambahkan section',
    section_updated: 'Mengubah section',
    section_deleted: 'Menghapus section',
    section_reordered: 'Mengubah urutan section',
    part_soal_created: 'Menambahkan part soal',
    part_soal_updated: 'Mengubah part soal',
    part_soal_deleted: 'Menghapus part soal',
    part_soal_reordered: 'Mengubah urutan part soal',
    program_tes_created: 'Menambahkan program tes',
    program_tes_updated: 'Mengubah program tes',
    program_tes_deleted: 'Menghapus program tes',
    fakultas_created: 'Menambahkan fakultas',
    fakultas_updated: 'Mengubah fakultas',
    fakultas_deleted: 'Menghapus fakultas',
    program_studi_created: 'Menambahkan program studi',
    program_studi_bulk_created: 'Menambahkan program studi secara massal',
    program_studi_updated: 'Mengubah program studi',
    program_studi_deleted: 'Menghapus program studi',
    interpretasi_skor_created: 'Menambahkan interpretasi skor',
    interpretasi_skor_bulk_created: 'Menambahkan interpretasi skor secara massal',
    interpretasi_skor_updated: 'Mengubah interpretasi skor',
    interpretasi_skor_deleted: 'Menghapus interpretasi skor',
    aturan_penilaian_saved: 'Menyimpan aturan penilaian',
};

const LABEL_PELANGGARAN = {
    tab_switch: 'Berpindah tab saat ujian',
    fullscreen_exit: 'Keluar dari layar penuh saat ujian',
    copy_paste: 'Menyalin atau menempel saat ujian',
    right_click: 'Klik kanan saat ujian',
    devtools: 'Membuka developer tools saat ujian',
    multiple_login: 'Login di beberapa perangkat',
    heartbeat_lost: 'Koneksi ujian terputus',
    window_blur: 'Berpindah jendela saat ujian',
    print_attempt: 'Mencoba mencetak saat ujian',
    refresh: 'Memuat ulang halaman saat ujian',
    browser_shortcut: 'Menggunakan shortcut browser saat ujian',
};

const LABEL_REVIEW = {
    sah: 'Menandai sesi ujian sah',
    tidak_sah: 'Menyatakan hasil ujian tidak sah',
    ujian_ulang: 'Meminta ujian ulang',
    dibatalkan: 'Membatalkan sesi ujian',
};

export function aktivitasLabel(log) {
    const description = String(log?.description || '').trim();

    if (!description) {
        return 'Aktivitas';
    }

    if (description.startsWith('violation:')) {
        const jenis = description.slice('violation:'.length);

        return LABEL_PELANGGARAN[jenis] || 'Melakukan pelanggaran ujian';
    }

    if (description.startsWith('review:')) {
        const keputusan = description.slice('review:'.length);

        return LABEL_REVIEW[keputusan] || 'Meninjau sesi ujian';
    }

    if (LABEL_AKTIVITAS[description]) {
        return LABEL_AKTIVITAS[description];
    }

    return description.replace(/_/g, ' ').replace(/^\w/, (huruf) => huruf.toUpperCase());
}

export function formatDateTime(value) {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
