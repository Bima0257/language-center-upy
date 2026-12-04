<script setup>
import { computed, h } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue'
import AppTabs from '@/Components/Ui/AppTabs.vue'
import AppDataTable from '@/Components/Ui/AppDataTable.vue'
import BaseBadge from '@/Components/Base/BaseBadge.vue'
import BaseButton from '@/Components/Base/BaseButton.vue'
import { IconEye } from '@tabler/icons-vue'

const props = defineProps({
    sesiUjian: { type: Object, default: () => ({ data: [], total: 0, per_page: 10 }) },
    filters: { type: Object, default: () => ({}) },
})

const tabs = [
    { value: 'resmi', label: 'Ujian Resmi' },
    { value: 'tryout', label: 'Try Out' },
]

const tabAktif = computed(() => (props.filters?.tab === 'tryout' ? 'tryout' : 'resmi'))

const emptyMessage = computed(() => (
    tabAktif.value === 'resmi'
        ? 'Belum ada riwayat ujian resmi.'
        : 'Belum ada riwayat tryout.'
))

function gantiTab(tab) {
    if (tab === tabAktif.value) return

    router.get(route('ujian.riwayat'), { tab }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function judulUjian(row) {
    return row.ujian?.judul || row.slot_ujian?.periode_ujian?.ujian?.judul || '-'
}

function namaProgramTes(row) {
    return row.ujian?.program_tes?.nama || row.slot_ujian?.periode_ujian?.ujian?.program_tes?.nama || '-'
}

function formatTanggal(value) {
    return value
        ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
        : '-'
}

function tanggalSesi(row) {
    return row.diserahkan_pada || row.dihentikan_pada || row.created_at
}

function hasilDibatalkan(row) {
    return ['ujian_ulang', 'dibatalkan'].includes(row.status_tinjauan)
}

function statusUjianVariant(row) {
    return row.status === 'submitted' ? 'success' : 'danger'
}

function statusUjianLabel(row) {
    return row.status === 'submitted' ? 'Selesai' : 'Dihentikan'
}

function tinjauanVariant(row) {
    if (row.status_tinjauan === 'sah') return 'success'
    if (row.status_tinjauan === 'ujian_ulang') return 'warning'

    return 'danger'
}

function tinjauanLabel(row) {
    if (row.status_tinjauan === 'sah') return 'Sah'
    if (row.status_tinjauan === 'ujian_ulang') return 'Ujian Ulang'
    if (row.status_tinjauan === 'dibatalkan') return 'Dibatalkan'

    return '—'
}

function keterangan(row) {
    const items = []

    if (row.alasan_penghentian) items.push(row.alasan_penghentian)
    if (row.catatan_tinjauan && row.catatan_tinjauan !== row.alasan_penghentian) {
        items.push(row.catatan_tinjauan)
    }

    return items
}

const columns = [
    {
        id: 'ujian',
        header: 'Ujian',
        enableSorting: false,
        cell: info => {
            const row = info.row.original

            return h('div', [
                h('p', { class: 'font-semibold text-text-heading' }, judulUjian(row)),
                h('p', { class: 'text-label-md text-text-muted' }, namaProgramTes(row)),
            ])
        },
    },
    {
        id: 'tanggal',
        header: 'Tanggal',
        enableSorting: false,
        cell: info => formatTanggal(tanggalSesi(info.row.original)),
    },
    {
        accessorKey: 'status',
        header: 'Status Ujian',
        enableSorting: false,
        cell: info => h(
            BaseBadge,
            { variant: statusUjianVariant(info.row.original) },
            () => statusUjianLabel(info.row.original),
        ),
    },
    {
        accessorKey: 'status_tinjauan',
        header: 'Tinjauan',
        enableSorting: false,
        cell: info => h(
            BaseBadge,
            {
                variant: info.getValue() ? tinjauanVariant(info.row.original) : 'neutral',
            },
            () => tinjauanLabel(info.row.original),
        ),
    },
    {
        accessorKey: 'skor_total',
        header: 'Skor',
        enableSorting: false,
        cell: info => {
            if (hasilDibatalkan(info.row.original)) {
                return '-'
            }

            return info.getValue() !== null
                ? `${info.getValue()}/${info.row.original.skor_total_maksimum ?? '-'}`
                : '-'
        },
    },
    {
        accessorKey: 'lulus',
        header: 'Hasil',
        enableSorting: false,
        cell: info => {
            if (hasilDibatalkan(info.row.original)) {
                return '-'
            }

            const lulus = info.getValue()

            if (lulus === null || lulus === undefined) {
                return '-'
            }

            return h(
                BaseBadge,
                { variant: lulus ? 'success' : 'danger' },
                () => (lulus ? 'Lulus' : 'Tidak Lulus'),
            )
        },
    },
    {
        accessorKey: 'label_tingkat',
        header: 'Tingkat',
        enableSorting: false,
        cell: info => (hasilDibatalkan(info.row.original) ? '-' : (info.getValue() || '-')),
    },
    {
        id: 'keterangan',
        header: 'Keterangan',
        enableSorting: false,
        cell: info => {
            const items = keterangan(info.row.original)

            if (items.length === 0) {
                return h('span', { class: 'text-label-md text-text-muted' }, '—')
            }

            return h(
                'div',
                { class: 'max-w-[18rem] space-y-0.5 text-label-md text-text-muted' },
                items.map((text, index) => h('p', { key: index, class: 'line-clamp-2' }, text)),
            )
        },
    },
    {
        id: 'aksi',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: info => {
            const row = info.row.original

            if (row.status === 'submitted' && !hasilDibatalkan(row)) {
                return h(
                    BaseButton,
                    {
                        href: route('ujian.hasil', row.id),
                        size: 'sm',
                        variant: 'secondary',
                        iconOnly: true,
                        'aria-label': `Lihat detail hasil ${judulUjian(row)}`,
                        title: 'Lihat detail hasil ujian',
                    },
                    () => h(IconEye, { size: 16 }),
                )
            }

            if (row.status_tinjauan === 'ujian_ulang') {
                return h(
                    BaseButton,
                    {
                        href: route('ujian.pendaftaran.daftar'),
                        size: 'sm',
                        variant: 'secondary',
                    },
                    () => 'Daftar Ujian Ulang',
                )
            }

            if (row.status_tinjauan === 'dibatalkan') {
                return h(
                    BaseButton,
                    {
                        href: route('ujian.pendaftaran.daftar'),
                        size: 'sm',
                        variant: 'secondary',
                    },
                    () => 'Daftar Ujian Lagi',
                )
            }

            return h('span', { class: 'text-label-md text-text-muted' }, '—')
        },
    },
]
</script>

<template>
    <Head title="Riwayat Ujian" />
    <TataLetakDasbor title="Riwayat Ujian" subtitle="Lihat hasil dan riwayat ujian resmi serta tryout Anda">
        <div>
            <AppTabs
                class="relative z-10 pl-3"
                :tabs="tabs"
                :model-value="tabAktif"
                @update:model-value="gantiTab"
            />

            <AppDataTable
                :key="tabAktif"
                class="-mt-px"
                :table-key="`profil-riwayat-ujian-${tabAktif}`"
                :data="sesiUjian.data ?? []"
                :columns="columns"
                :page-size="Number(sesiUjian.per_page) || 10"
                :page-size-options="[10, 25, 50, 100]"
                :server-total-rows="sesiUjian.total ?? 0"
                :reload-only="['sesiUjian', 'filters']"
                :empty-message="emptyMessage"
                server-side
                searchable
                search-placeholder="Cari ujian atau program tes..."
            />
        </div>
    </TataLetakDasbor>
</template>
