export const jenisPesertaOptions = [
    { value: 'mahasiswa', label: 'Mahasiswa' },
    { value: 'dosen', label: 'Dosen' },
    { value: 'umum', label: 'Umum' },
];

export const jenisPesertaLabel = {
    mahasiswa: 'Mahasiswa',
    dosen: 'Dosen',
    umum: 'Umum',
};

export const jenisPesertaIdentitasLabel = {
    mahasiswa: 'NIM',
    dosen: 'NIDN/NIP',
    umum: 'Nomor Identitas',
};

export const jenisPesertaVariant = {
    mahasiswa: 'secondary',
    dosen: 'pastel-blue',
    umum: 'pastel-purple',
};

export const jenisPesertaFields = {
    mahasiswa: ['nomor_identitas', 'fakultas_id', 'program_studi_id', 'tahun_mulai'],
    dosen: ['nomor_identitas', 'fakultas_id', 'program_studi_id'],
    umum: ['nomor_identitas', 'institusi'],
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
