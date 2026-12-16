<script setup>
import { computed, h } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { IconDownload, IconEye, IconFileDescription } from '@tabler/icons-vue'
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue'
import AppDataTable from '@/Components/Ui/AppDataTable.vue'
import AppTabs from '@/Components/Ui/AppTabs.vue'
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
const canExport = computed(() => userPermissions.value.includes('admin.laporan.hasil.ekspor'))
const canPreview = computed(() => userPermissions.value.includes('admin.laporan.hasil.preview'))
const canDetail = computed(() => userPermissions.value.includes('pengawas.sesi.detail'))

const pelaksanaanAktif = computed(() => (
    props.filters?.pelaksanaan === 'offline' ? 'offline' : 'online'
))
const tabsPelaksanaan = [
    { value: 'online', label: 'Online' },
    { value: 'offline', label: 'Offline' },
]

function gantiPelaksanaan(pelaksanaan) {
    if (pelaksanaan === pelaksanaanAktif.value) return

    const query = new URLSearchParams(window.location.search)
    query.set('pelaksanaan', pelaksanaan)
    query.set('page', '1')

    router.get(route('admin.laporan.hasil'), Object.fromEntries(query.entries()), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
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
    tanggal_mulai: props.filters.tanggal_mulai || undefined,
    tanggal_selesai: props.filters.tanggal_selesai || undefined,
}

function eksporExcel() {
    if (!canExport.value) return

    const query = new URLSearchParams(window.location.search)

    window.location.assign(`${route('admin.laporan.hasil.ekspor')}?${query.toString()}`)
}

function previewUrl(sesi) {
    const query = typeof window === 'undefined' ? '' : window.location.search

    return `${route('admin.laporan.hasil.preview', sesi.id)}${query}`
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

function formatTanggal(value) {
    if (!value) return '-'

    return new Date(value).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

function hasilTidakSah(sesi) {
    return sesi.status_tinjauan === 'tidak_sah'
}

function skorLabel(sesi) {
    if (hasilTidakSah(sesi) || sesi.skor_total === null) return '-'

    return `${sesi.skor_total}/${sesi.skor_total_maksimum ?? '-'}`
}

function kelulusanLabel(sesi) {
    if (hasilTidakSah(sesi) || sesi.lulus === null) return '-'

    return sesi.lulus ? 'Lulus' : 'Tidak Lulus'
}

const columns = computed(() => [
    {
        accessorKey: 'pengguna',
        header: 'Peserta',
        enableSorting: false,
        meta: { cellClass: 'font-medium text-text-heading' },
        cell: (info) => {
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
        cell: (info) => labelUjian(info.row.original),
    },
    {
        accessorKey: 'dimulai_pada',
        header: 'Tanggal Ujian',
        cell: (info) => formatTanggal(info.getValue()),
    },
    {
        accessorKey: 'skor_total',
        header: 'Skor',
        cell: (info) => skorLabel(info.row.original),
    },
    {
        accessorKey: 'tingkat_cefr',
        header: 'Tingkat',
        enableSorting: false,
        cell: (info) => {
            const sesi = info.row.original

            if (!sesi.tingkat_cefr) return '-'

            return h('div', { class: 'flex flex-col' }, [
                h('span', { class: 'font-semibold text-text-heading' }, sesi.tingkat_cefr),
                sesi.label_tingkat
                    ? h('span', { class: 'text-label-md text-text-muted' }, sesi.label_tingkat)
                    : null,
            ].filter(Boolean))
        },
    },
    {
        accessorKey: 'lulus',
        header: 'Kelulusan',
        enableSorting: false,
        cell: (info) => {
            const sesi = info.row.original
            const label = kelulusanLabel(sesi)

            if (label === '-') return '-'

            return h(
                BaseBadge,
                { variant: sesi.lulus ? 'success' : 'danger' },
                () => label,
            )
        },
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: (info) => {
            const sesi = info.row.original
            const tombol = []

            if (canDetail.value && sesi.slot_ujian_id) {
                tombol.push(h(
                    BaseButton,
                    {
                        href: route('pengawas.sesi.detail', sesi.id),
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Lihat detail sesi',
                        'aria-label': 'Lihat detail sesi',
                    },
                    () => h(IconEye, { size: 16 }),
                ))
            }

            if (canPreview.value && sesi.status === 'submitted' && !hasilTidakSah(sesi)) {
                tombol.push(h(
                    BaseButton,
                    {
                        href: previewUrl(sesi),
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Pratinjau hasil ujian',
                        'aria-label': 'Pratinjau hasil ujian',
                    },
                    () => h(IconFileDescription, { size: 16 }),
                ))
            }

            if (tombol.length === 0) {
                return h('span', { class: 'text-label-md text-text-muted' }, '-')
            }

            return h('div', { class: 'flex items-center justify-center gap-1' }, tombol)
        },
    },
])
</script>

<template>
    <Head title="Rekap Hasil Ujian" />
    <TataLetakDasbor title="Rekap Hasil Ujian" subtitle="Rekap hasil ujian peserta dari sesi yang tersimpan">
        <div>
            <AppTabs
                class="relative z-10 pl-3"
                :tabs="tabsPelaksanaan"
                :model-value="pelaksanaanAktif"
                @update:model-value="gantiPelaksanaan"
            />

            <AppDataTable
                :key="pelaksanaanAktif"
                class="-mt-px"
                :table-key="`admin-laporan-rekap-hasil-${pelaksanaanAktif}`"
                :data="sesiUjian.data"
                :columns="columns"
                title="Rekap Hasil Ujian Peserta"
                searchable
                search-placeholder="Cari peserta, email, atau ujian..."
                :header-uppercase="false"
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
        </div>
    </TataLetakDasbor>
</template>
