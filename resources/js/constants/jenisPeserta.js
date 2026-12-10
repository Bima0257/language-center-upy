export const jenisPesertaOptions = [
    { value: 'mahasiswa', label: 'Mahasiswa' },
    { value: 'dosen', label: 'Dosen' },
];

export const jenisPesertaLabel = {
    mahasiswa: 'Mahasiswa',
    dosen: 'Dosen',
};

export const jenisPesertaIdentitasLabel = {
    mahasiswa: 'NIM',
    dosen: 'NIDN/NIP',
};

export const jenisPesertaVariant = {
    mahasiswa: 'secondary',
    dosen: 'pastel-blue',
};

export const jenisPesertaFields = {
    mahasiswa: ['nomor_identitas', 'fakultas_id', 'program_studi_id', 'tahun_mulai'],
    dosen: ['nomor_identitas', 'fakultas_id', 'program_studi_id'],
};

export function fieldIdentitasPeserta(value) {
    return jenisPesertaFields[value] || [];
}

export function labelJenisPeserta(value) {
    return jenisPesertaLabel[value] || value || '-';
}

export function labelIdentitasPeserta(value) {
    return jenisPesertaIdentitasLabel[value] || 'Identitas';
}
