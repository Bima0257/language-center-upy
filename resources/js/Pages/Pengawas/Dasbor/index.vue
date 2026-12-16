<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, h, onMounted, onUnmounted, ref, watch } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import AppTabs from '@/Components/Ui/AppTabs.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import { jenisPesertaIdentitasLabel } from '@/constants/jenisPeserta';
import { IconEye } from '@tabler/icons-vue';

const props = defineProps({
    sesiAktif: { type: Array, default: () => [] },
    sesiDitandai: { type: Array, default: () => [] },
    totalSesiAktif: { type: Number, default: 0 },
    totalSesiDitandai: { type: Number, default: 0 },
    filters: { type: Object, default: () => ({}) },
    canViewFlagged: { type: Boolean, default: false },
    canViewDetail: { type: Boolean, default: false },
    halamanDitandai: { type: Boolean, default: false },
});

const activeTab = ref(
    props.halamanDitandai || (props.canViewFlagged && props.filters?.tab === 'ditandai')
        ? 'ditandai'
        : 'aktif',
);
const tabs = computed(() => {
    const items = [];

    if (!props.halamanDitandai) {
        items.push({ value: 'aktif', label: `Sesi Aktif (${props.totalSesiAktif})` });
    }

    if (props.canViewFlagged) {
        items.push({ value: 'ditandai', label: `Perlu Tinjauan (${props.totalSesiDitandai})` });
    }

    return items;
});

const tableData = computed(() => (
    activeTab.value === 'aktif' ? props.sesiAktif : props.sesiDitandai
));

const tableTotal = computed(() => (
    activeTab.value === 'aktif' ? props.totalSesiAktif : props.totalSesiDitandai
));

function switchTab(tab) {
    if (tab === activeTab.value || (tab === 'ditandai' && !props.canViewFlagged)) return;

    activeTab.value = tab;
    router.get(route('pengawas.dasbor'), { tab }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const tableTitle = computed(() => (
    activeTab.value === 'aktif' ? 'Sesi Aktif' : 'Perlu Tinjauan'
));

const tableKey = computed(() => `pengawas-monitoring-${activeTab.value}`);

const emptyMessage = computed(() => (
    activeTab.value === 'aktif'
        ? 'Tidak ada sesi ujian aktif.'
        : 'Semua sesi dalam keadaan baik.'
));

const searchPlaceholder = computed(() => (
    activeTab.value === 'aktif'
        ? 'Cari peserta atau ujian...'
        : 'Cari peserta atau alasan tinjauan...'
));

function formatJam(value) {
    if (!value) return '-';

    return new Date(value).toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatDurasi(startedAt) {
    if (!startedAt) return '-';

    const totalMenit = Math.max(0, Math.floor((Date.now() - new Date(startedAt).getTime()) / 60000));

    if (totalMenit < 1) return '<1m';

    const hari = Math.floor(totalMenit / 1440);
    const jam = Math.floor((totalMenit % 1440) / 60);
    const menit = totalMenit % 60;

    if (hari > 0) return `${hari} hari ${jam}j ${menit}m`;
    if (jam > 0) return `${jam}j ${menit}m`;

    return `${menit}m`;
}

function durasiUjian(sesiUjian) {
    return Number(
        sesiUjian.ujian?.durasi_menit
        ?? sesiUjian.slot_ujian?.periode_ujian?.ujian?.durasi_menit
        ?? 0,
    );
}

function melebihiDurasi(sesiUjian) {
    const batas = durasiUjian(sesiUjian);

    if (batas <= 0 || !sesiUjian.dimulai_pada) return false;

    const menit = Math.max(0, Math.floor((Date.now() - new Date(sesiUjian.dimulai_pada).getTime()) / 60000));

    return menit > batas;
}

function durasiCell(sesiUjian) {
    return h('div', { class: 'whitespace-nowrap' }, [
        h('p', { class: 'text-body-md font-medium text-text-heading' }, formatDurasi(sesiUjian.dimulai_pada)),
        ...(melebihiDurasi(sesiUjian)
            ? [h('p', { class: 'text-label-md text-warning' }, 'Melebihi durasi')]
            : []),
    ]);
}

function judulUjian(sesiUjian) {
    return sesiUjian.ujian?.judul
        || sesiUjian.slot_ujian?.periode_ujian?.ujian?.judul
        || '-';
}

function identitasPeserta(pengguna) {
    const profil = pengguna?.profil_peserta;

    if (!profil) return 'Identitas: -';

    const label = jenisPesertaIdentitasLabel[profil.jenis_peserta] || 'Identitas';

    return `${label}: ${profil.nomor_identitas || '-'}`;
}

function jumlahTerjawab(sesiUjian) {
    return sesiUjian.jawaban_count ?? sesiUjian.jawaban?.length ?? 0;
}

function pelanggaranVariant(sesiUjian) {
    const jumlah = Number(sesiUjian.jumlah_pelanggaran || 0);
    const batas = Number(sesiUjian.batas_pelanggaran ?? 3);

    if (jumlah > batas) return 'danger';
    if (batas > 0 && jumlah === batas) return 'warning';
    if (jumlah > 0) return 'warning';

    return 'neutral';
}

function pelanggaranLabel(sesiUjian) {
    const jumlah = Number(sesiUjian.jumlah_pelanggaran || 0);
    const batas = Number(sesiUjian.batas_pelanggaran ?? 3);

    return `${jumlah}/${batas}`;
}

const statusSesiLabels = {
    pending: 'Menunggu',
    in_progress: 'Berlangsung',
    submitted: 'Selesai',
    terminated: 'Dihentikan',
};

const statusSesiVariants = {
    pending: 'warning',
    in_progress: 'pastel-blue',
    submitted: 'success',
    terminated: 'danger',
};

function statusSesi(sesiUjian) {
    return statusSesiLabels[sesiUjian.status] || sesiUjian.status || '-';
}

function statusSesiVariant(sesiUjian) {
    return statusSesiVariants[sesiUjian.status] || 'neutral';
}

function aksiDetail(sesiUjian, title = 'Lihat detail sesi') {
    return h(
        BaseButton,
        {
            href: route('pengawas.sesi.detail', sesiUjian.id),
            variant: 'secondary',
            iconOnly: true,
            title,
            'aria-label': title,
        },
        () => h(IconEye, { size: 16 }),
    );
}

const columnsAktif = [
    {
        id: 'pengguna',
        header: 'Peserta',
        accessorFn: (sesiUjian) => sesiUjian.pengguna?.name || '',
        cell: (info) => h('div', { class: 'min-w-0' }, [
            h('p', { class: 'truncate text-body-md font-medium text-text-heading' }, info.row.original.pengguna?.name || '-'),
            h('p', { class: 'truncate text-label-md text-text-muted' }, identitasPeserta(info.row.original.pengguna)),
        ]),
    },
    {
        id: 'ujian',
        header: 'Ujian',
        accessorFn: (sesiUjian) => judulUjian(sesiUjian),
        cell: (info) => h('p', { class: 'max-w-xs truncate text-body-md text-text-body' }, judulUjian(info.row.original)),
    },
    {
        accessorKey: 'dimulai_pada',
        header: 'Mulai',
        cell: (info) => h('p', { class: 'whitespace-nowrap text-body-md font-medium text-text-heading' }, formatJam(info.getValue())),
    },
    {
        id: 'durasi',
        header: 'Durasi',
        accessorFn: (sesiUjian) => sesiUjian.dimulai_pada,
        cell: (info) => durasiCell(info.row.original),
    },
    {
        accessorKey: 'jumlah_pelanggaran',
        header: 'Pelanggaran',
        meta: { align: 'center' },
        cell: (info) => h('div', { class: 'flex flex-col items-center gap-1' }, [
            h(
                BaseBadge,
                { variant: pelanggaranVariant(info.row.original) },
                () => pelanggaranLabel(info.row.original),
            ),
            ...(info.row.original.ditandai
                ? [h(BaseBadge, { variant: 'warning' }, () => 'Ditandai')]
                : []),
        ]),
    },
    {
        id: 'terjawab',
        header: 'Terjawab',
        meta: { align: 'center' },
        cell: (info) => h('span', { class: 'text-body-md tabular-nums text-text-body' }, jumlahTerjawab(info.row.original)),
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: (info) => aksiDetail(info.row.original),
    },
];

const columnsDitandai = [
    {
        id: 'pengguna',
        header: 'Peserta',
        accessorFn: (sesiUjian) => sesiUjian.pengguna?.name || '',
        cell: (info) => h('div', { class: 'min-w-0' }, [
            h('p', { class: 'truncate text-body-md font-medium text-text-heading' }, info.row.original.pengguna?.name || '-'),
            h('p', { class: 'truncate text-label-md text-text-muted' }, identitasPeserta(info.row.original.pengguna)),
        ]),
    },
    {
        id: 'ujian',
        header: 'Ujian',
        accessorFn: (sesiUjian) => judulUjian(sesiUjian),
        cell: (info) => h('p', { class: 'max-w-xs truncate text-body-md text-text-body' }, judulUjian(info.row.original)),
    },
    {
        id: 'status',
        header: 'Status',
        cell: (info) => h(
            BaseBadge,
            { variant: statusSesiVariant(info.row.original) },
            () => statusSesi(info.row.original),
        ),
    },
    {
        accessorKey: 'alasan_penandaan',
        header: 'Alasan',
        cell: (info) => h('p', { class: 'max-w-xs truncate text-body-md text-text-muted' }, info.getValue() || '-'),
    },
    {
        id: 'durasi',
        header: 'Durasi',
        accessorFn: (sesiUjian) => sesiUjian.dimulai_pada,
        cell: (info) => durasiCell(info.row.original),
    },
    {
        accessorKey: 'jumlah_pelanggaran',
        header: 'Pelanggaran',
        meta: { align: 'center' },
        cell: (info) => h(
            BaseBadge,
            { variant: pelanggaranVariant(info.row.original) },
            () => pelanggaranLabel(info.row.original),
        ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: (info) => h(
            BaseButton,
            {
                href: route('pengawas.sesi.detail', info.row.original.id),
                variant: 'secondary',
                iconOnly: true,
                title: 'Tinjau sesi',
                'aria-label': 'Tinjau sesi',
            },
            () => h(IconEye, { size: 16 }),
        ),
    },
];

const tableColumns = computed(() => {
    const columns = activeTab.value === 'aktif' ? columnsAktif : columnsDitandai;

    return props.canViewDetail
        ? columns
        : columns.filter((column) => column.id !== 'actions');
});

const REFRESH_INTERVAL_MS = 10000;
const reloadProps = ['sesiAktif', 'sesiDitandai', 'totalSesiAktif', 'totalSesiDitandai'];
const adaSesiAktif = computed(() => Number(props.totalSesiAktif || 0) > 0);

let refreshInterval = null;
let refreshInFlight = false;

function stopAutoRefresh() {
    if (refreshInterval !== null) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

function refreshSesiAktif() {
    if (refreshInFlight) return;
    if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;

    refreshInFlight = true;

    router.reload({
        preserveScroll: true,
        preserveState: true,
        only: reloadProps,
        onFinish: () => {
            refreshInFlight = false;
        },
    });
}

function startAutoRefresh() {
    if (refreshInterval !== null) return;

    refreshInterval = setInterval(refreshSesiAktif, REFRESH_INTERVAL_MS);
}

onMounted(() => {
    if (adaSesiAktif.value) {
        startAutoRefresh();
    }
});

watch(adaSesiAktif, (aktif) => {
    if (aktif) {
        startAutoRefresh();
    } else {
        stopAutoRefresh();
    }
});

onUnmounted(() => {
    stopAutoRefresh();
    refreshInFlight = false;
});
</script>

<template>
    <Head title="Monitoring Ujian" />
    <TataLetakDasbor
        title="Monitoring Ujian"
        subtitle="Pantau sesi ujian yang sedang berjalan dan perlu ditinjau"
    >
        <AppTabs
            :model-value="activeTab"
            :tabs="tabs"
            class="relative z-10 pl-3"
            @update:model-value="switchTab"
        />

        <AppDataTable
            :key="activeTab"
            :table-key="tableKey"
            :data="tableData"
            :columns="tableColumns"
            :title="tableTitle"
            searchable
            server-side
            :server-total-rows="tableTotal"
            :reload-only="reloadProps"
            :search-placeholder="searchPlaceholder"
            :show-row-number="false"
            :page-size="Number(props.filters?.per_page) || 10"
            :page-size-options="[10, 25, 50]"
            :empty-message="emptyMessage"
        />
    </TataLetakDasbor>
</template>
