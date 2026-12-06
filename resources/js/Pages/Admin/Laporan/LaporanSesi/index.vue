<script setup>
import { computed, h, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import { IconDownload, IconEye } from '@tabler/icons-vue'
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue'
import AppDataTable from '@/Components/Ui/AppDataTable.vue'
import BaseBadge from '@/Components/Base/BaseBadge.vue'
import BaseButton from '@/Components/Base/BaseButton.vue'
import BaseDatePicker from '@/Components/Base/BaseDatePicker.vue'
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
    statuses: { type: Array, default: () => [] },
})

const tanggalMulai = ref(props.filters.tanggal_mulai || '')
const tanggalSelesai = ref(props.filters.tanggal_selesai || '')

const statusLabels = {
    submitted: 'Selesai',
    terminated: 'Dihentikan',
    in_progress: 'Berlangsung',
    pending: 'Menunggu',
}

const tinjauanLabels = {
    sah: 'Sah',
    ujian_ulang: 'Ujian Ulang',
    dibatalkan: 'Dibatalkan',
}

function hasilDibatalkan(row) {
    return ['ujian_ulang', 'dibatalkan'].includes(row.status_tinjauan)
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
        key: 'status',
        label: 'Status',
        options: props.statuses,
    },
]

const initialFilters = {
    program_tes_id: props.filters.program_tes_id || undefined,
    ujian_id: props.filters.ujian_id || undefined,
    status: props.filters.status || undefined,
}

const fixedFilters = computed(() => ({
    tanggal_mulai: tanggalMulai.value || undefined,
    tanggal_selesai: tanggalSelesai.value || undefined,
}))

watch(() => props.filters, filters => {
    tanggalMulai.value = filters.tanggal_mulai || ''
    tanggalSelesai.value = filters.tanggal_selesai || ''
})

function resetTanggal() {
    tanggalMulai.value = ''
    tanggalSelesai.value = ''
}

function eksporExcel() {
    const query = new URLSearchParams(window.location.search)

    window.location.assign(`${route('admin.laporan.sesi.ekspor')}?${query.toString()}`)
}

const columns = [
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
        cell: info => info.row.original.ujian?.judul || info.row.original.slot_ujian?.periode_ujian?.ujian?.judul || '-',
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
                    variant: value === 'sah' ? 'success' : (value === 'ujian_ulang' ? 'warning' : 'danger'),
                },
                () => tinjauanLabels[value] || value,
            )
        },
    },
    {
        accessorKey: 'skor_total',
        header: 'Skor',
        cell: info => (hasilDibatalkan(info.row.original) || info.getValue() === null
            ? '-'
            : `${info.getValue()}/${info.row.original.skor_total_maksimum ?? '-'}`),
    },
    {
        accessorKey: 'jumlah_pelanggaran',
        header: 'Pelanggaran',
        cell: info => info.getValue() || 0,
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
        cell: info => h(
            BaseButton,
            {
                href: route('pengawas.sesi.detail', info.row.original.id),
                variant: 'secondary',
                iconOnly: true,
                title: 'Lihat detail sesi',
                'aria-label': 'Lihat detail sesi',
            },
            () => h(IconEye, { size: 16 }),
        ),
    },
]
</script>

<template>
    <Head title="Laporan Sesi" />
    <TataLetakDasbor title="Laporan Sesi" subtitle="Tinjau hasil, skor, dan pelanggaran sesi ujian">
        <div class="mb-4 flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-52">
                <label class="mb-1.5 block text-label-md font-medium text-text-heading">
                    Dari tanggal dibuat
                </label>
                <BaseDatePicker v-model="tanggalMulai" placeholder="Mulai tanggal dibuat" />
            </div>
            <div class="w-full sm:w-52">
                <label class="mb-1.5 block text-label-md font-medium text-text-heading">
                    Sampai tanggal dibuat
                </label>
                <BaseDatePicker v-model="tanggalSelesai" :min="tanggalMulai" placeholder="Sampai tanggal dibuat" />
            </div>
            <BaseButton
                v-if="tanggalMulai || tanggalSelesai"
                type="button"
                variant="ghost"
                size="sm"
                @click="resetTanggal"
            >
                Reset tanggal
            </BaseButton>
        </div>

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
            :fixed-filters="fixedFilters"
            :page-size="Number(sesiUjian.per_page) || 10"
            :page-size-options="[10, 25, 50, 100]"
        >
            <template #actions>
                <BaseButton type="button" variant="secondary" size="sm" @click="eksporExcel">
                    <IconDownload :size="16" />
                    Ekspor Excel
                </BaseButton>
            </template>
        </AppDataTable>
    </TataLetakDasbor>
</template>
