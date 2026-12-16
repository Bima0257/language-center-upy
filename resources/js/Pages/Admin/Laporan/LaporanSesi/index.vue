<script setup>
import { computed, h } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import { IconDownload, IconEye } from '@tabler/icons-vue'
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue'
import AppDataTable from '@/Components/Ui/AppDataTable.vue'
import BaseBadge from '@/Components/Base/BaseBadge.vue'
import BaseButton from '@/Components/Base/BaseButton.vue'
import {
    jenisPesertaIdentitasLabel,
    jenisPesertaLabel,
    jenisPesertaVariant,
} from '@/constants/jenisPeserta'

const props = defineProps({
    sesiUjian: { type: Object, default: () => ({ data: [], total: 0, per_page: 10 }) },
    filters: { type: Object, default: () => ({}) },
    programTes: { type: Array, default: () => [] },
    ujian: { type: Array, default: () => [] },
    periodeUjian: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
})

const page = usePage()
const userPermissions = computed(() => page.props.auth?.permissions || [])
const canExport = computed(() => userPermissions.value.includes('admin.laporan.sesi.ekspor'))
const canDetail = computed(() => userPermissions.value.includes('pengawas.sesi.detail'))

const statusLabels = {
    submitted: 'Selesai',
    terminated: 'Dihentikan',
    in_progress: 'Berlangsung',
    pending: 'Menunggu',
}

const tinjauanLabels = {
    sah: 'Sah',
    tidak_sah: 'Tidak Sah',
}

function hasilTidakSah(row) {
    return row.status_tinjauan === 'tidak_sah'
}

const tableFilters = [
    {
        key: 'program_tes_id',
        label: 'Program Tes',
        options: props.programTes,
    },
    {
        key: 'ujian_id',
        label: 'Ujian',
        options: props.ujian,
    },
    {
        key: 'periode_ujian_id',
        label: 'Periode Ujian',
        options: props.periodeUjian,
    },
    {
        key: 'status',
        label: 'Status',
        options: props.statuses,
    },
    {
        key: 'pelaksanaan',
        label: 'Pelaksanaan',
        options: [
            { value: 'online', label: 'Online' },
            { value: 'offline', label: 'Offline' },
        ],
    },
    {
        key: 'tanggal_mulai',
        label: 'Dari Tanggal',
        type: 'date',
    },
    {
        key: 'tanggal_selesai',
        label: 'Sampai Tanggal',
        type: 'date',
    },
]

const initialFilters = {
    program_tes_id: props.filters.program_tes_id || undefined,
    ujian_id: props.filters.ujian_id || undefined,
    periode_ujian_id: props.filters.periode_ujian_id || undefined,
    status: props.filters.status || undefined,
    pelaksanaan: props.filters.pelaksanaan || undefined,
    tanggal_mulai: props.filters.tanggal_mulai || undefined,
    tanggal_selesai: props.filters.tanggal_selesai || undefined,
}

function eksporExcel() {
    if (!canExport.value) return

    const query = new URLSearchParams(window.location.search)

    window.location.assign(`${route('admin.laporan.sesi.ekspor')}?${query.toString()}`)
}

function ujianUntuk(sesi) {
    return sesi.ujian ?? sesi.slot_ujian?.periode_ujian?.ujian ?? null
}

function labelUjian(sesi) {
    const ujian = ujianUntuk(sesi)
    const bagian = [
        ujian?.program_tes?.nama?.trim(),
        ujian?.judul?.trim(),
    ].filter(Boolean)

    return bagian.length ? bagian.join(' - ') : '-'
}

const columns = computed(() => [
    {
        accessorKey: 'pengguna',
        header: 'Peserta',
        enableSorting: false,
        meta: { cellClass: 'font-medium text-text-heading' },
        cell: info => {
            const pengguna = info.row.original.pengguna
            const profil = pengguna?.profil_peserta
            const jenis = profil?.jenis_peserta
            const children = [
                h('p', { class: 'font-medium text-text-heading' }, pengguna?.name || '-'),
            ]

            if (jenis) {
                const labelIdentitas = jenisPesertaIdentitasLabel[jenis] || 'Identitas'

                children.push(h('div', { class: 'mt-1 flex flex-wrap items-center gap-1' }, [
                    h(BaseBadge, { variant: jenisPesertaVariant[jenis] || 'neutral' }, () => jenisPesertaLabel[jenis] || jenis),
                    h('span', { class: 'text-label-md text-text-muted' }, `${labelIdentitas}: ${profil?.nomor_identitas || '-'}`),
                ]))
            }

            return h('div', children)
        },
    },
    {
        accessorKey: 'ujian',
        header: 'Ujian',
        enableSorting: false,
        cell: info => labelUjian(info.row.original),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: info => statusLabels[info.getValue()] || info.getValue(),
    },
    {
        accessorKey: 'status_tinjauan',
        header: 'Tinjauan',
        enableSorting: false,
        cell: info => {
            const value = info.getValue()

            if (!value) {
                return '-'
            }

            return h(
                BaseBadge,
                {
                    variant: value === 'sah' ? 'success' : 'danger',
                },
                () => tinjauanLabels[value] || value,
            )
        },
    },
    {
        accessorKey: 'skor_total',
        header: 'Skor',
        cell: info => (hasilTidakSah(info.row.original) || info.getValue() === null
            ? '-'
            : `${info.getValue()}/${info.row.original.skor_total_maksimum ?? '-'}`),
    },
    {
        accessorKey: 'jumlah_pelanggaran',
        header: 'Pelanggaran',
        cell: info => info.getValue() || 0,
    },
    {
        accessorKey: 'lulus',
        header: 'Kelulusan',
        enableSorting: false,
        cell: info => {
            const sesi = info.row.original

            if (hasilTidakSah(sesi) || sesi.lulus === null) return '-'

            return h(
                BaseBadge,
                { variant: sesi.lulus ? 'success' : 'danger' },
                () => (sesi.lulus ? 'Lulus' : 'Tidak Lulus'),
            )
        },
    },
    {
        accessorKey: 'created_at',
        header: 'Tanggal Dibuat',
        cell: info => (info.getValue() ? new Date(info.getValue()).toLocaleDateString('id-ID') : '-'),
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: info => {
            if (!canDetail.value || !info.row.original.slot_ujian_id) {
                return h('span', { class: 'text-label-md text-text-muted' }, '-')
            }

            return h(
                BaseButton,
                {
                    href: route('pengawas.sesi.detail', info.row.original.id),
                    variant: 'secondary',
                    iconOnly: true,
                    title: 'Lihat detail sesi',
                    'aria-label': 'Lihat detail sesi',
                },
                () => h(IconEye, { size: 16 }),
            )
        },
    },
])
</script>

<template>
    <Head title="Laporan Sesi" />
    <TataLetakDasbor title="Laporan Sesi" subtitle="Tinjau hasil, skor, dan pelanggaran sesi ujian">
        <AppDataTable
            table-key="admin-laporan-sesi"
            :data="sesiUjian.data"
            :columns="columns"
            title="Daftar Sesi Ujian"
            searchable
            search-placeholder="Cari peserta atau ujian..."
            server-side
            :server-total-rows="sesiUjian.total"
            :reload-only="['sesiUjian', 'filters']"
            :filters="tableFilters"
            :initial-filters="initialFilters"
            :page-size="Number(sesiUjian.per_page) || 10"
            :page-size-options="[10, 25, 50, 100]"
        >
            <template #actions>
                <BaseButton v-if="canExport" type="button" variant="secondary" size="sm" @click="eksporExcel">
                    <IconDownload :size="16" />
                    Ekspor Excel
                </BaseButton>
            </template>
        </AppDataTable>
    </TataLetakDasbor>
</template>
