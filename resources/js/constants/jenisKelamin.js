export const jenisKelaminOptions = [
    { value: 'laki-laki', label: 'Laki-laki' },
    { value: 'perempuan', label: 'Perempuan' },
];

export const jenisKelaminLabel = {
    'laki-laki': 'Laki-laki',
    perempuan: 'Perempuan',
};

export function labelJenisKelamin(value) {
    return jenisKelaminLabel[value] || value || '—';
}
