<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, h, ref } from 'vue';
import { IconEye, IconUser } from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseIconBadge from '@/Components/Base/BaseIconBadge.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';
import { aktivitasLabel, formatDateTime } from '@/Pages/Admin/CatatanAktivitas/utils';

const props = defineProps({
    mode: { type: String, default: 'pengguna' },
    pengguna: { type: Object, default: () => ({ data: [], total: 0 }) },
    logs: { type: Object, default: () => ({ data: [], total: 0 }) },
    penggunaTerpilih: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
    opsiFilter: { type: Object, default: () => ({ event: [], subject_type: [] }) },
});

const showLogDetail = ref(false);
const selectedLog = ref(null);

function openLogDetail(log) {
    selectedLog.value = log;
    showLogDetail.value = true;
}

function closeLogDetail() {
    showLogDetail.value = false;
    selectedLog.value = null;
}

function labelSubjectType(value) {
    if (!value) return '-';

    const bagian = String(value).split('\\');

    return bagian[bagian.length - 1] || '-';
}

function formatProperties(value) {
    if (value === null || value === undefined) return '-';
    if (typeof value === 'string') return value;
    if (typeof value !== 'object') return String(value);
    if (Object.keys(value).length === 0) return '-';

    try {
        return JSON.stringify(value, null, 2);
    } catch {
        return String(value);
    }
}

const logFilters = computed(() => [
    {
        key: 'event',
        label: 'Event',
        options: (props.opsiFilter?.event ?? []).map(event => ({ value: event, label: event })),
    },
    {
        key: 'subject_type',
        label: 'Objek',
        options: (props.opsiFilter?.subject_type ?? []).map(type => ({
            value: type,
            label: labelSubjectType(type),
        })),
    },
    { key: 'tanggal_mulai', label: 'Dari Tanggal', type: 'date' },
    { key: 'tanggal_selesai', label: 'Sampai Tanggal', type: 'date' },
]);

const initialLogFilters = computed(() => ({
    event: props.filters?.event || undefined,
    subject_type: props.filters?.subject_type || undefined,
    tanggal_mulai: props.filters?.tanggal_mulai || undefined,
    tanggal_selesai: props.filters?.tanggal_selesai || undefined,
}));

const isDetail = computed(() => props.mode === 'logs');
const pageTitle = computed(() => (isDetail.value ? 'Log Aktivitas Pengguna' : 'Log Aktivitas'));
const pageSubtitle = computed(() => {
    if (!isDetail.value) {
        return 'Daftar pengguna dan aktivitasnya di sistem';
    }

    const nama = props.penggunaTerpilih?.name || 'pengguna';
    const email = props.penggunaTerpilih?.email;

    return email
        ? `Seluruh aktivitas ${nama} (${email})`
        : `Seluruh aktivitas ${nama}`;
});
const backHref = computed(() => (
    isDetail.value ? route('admin.catatan-aktivitas.daftar') : null
));

const penggunaColumns = [
    {
        accessorKey: 'name',
        header: 'Pengguna',
        cell: (info) => h('div', { class: 'flex items-center gap-3' }, [
            h(BaseIconBadge, { size: 36 }, () => h(IconUser, { size: 16 })),
            h('div', { class: 'min-w-0' }, [
                h('p', { class: 'truncate text-body-md font-medium text-text-heading' }, info.getValue()),
                h('p', { class: 'truncate text-label-md text-text-muted' }, info.row.original.email),
            ]),
        ]),
    },
    {
        accessorKey: 'logs_count',
        header: 'Total Log',
        cell: (info) => h(BaseBadge, { variant: 'neutral' }, () => `${info.getValue()} log`),
    },
    {
        accessorKey: 'last_activity_at',
        header: 'Aktivitas Terakhir',
        cell: (info) => formatDateTime(info.getValue()),
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: (info) => h(
            BaseButton,
            {
                href: route('admin.catatan-aktivitas.daftar', { causer_id: info.row.original.id }),
                variant: 'secondary',
                iconOnly: true,
                title: 'Lihat detail aktivitas pengguna',
                'aria-label': 'Lihat detail aktivitas pengguna',
            },
            () => h(IconEye, { size: 16 }),
        ),
    },
];

const logColumns = [
    {
        accessorKey: 'description',
        header: 'Aktivitas',
        enableSorting: false,
        cell: (info) => h(
            'p',
            { class: 'text-body-md text-text-body' },
            aktivitasLabel(info.row.original),
        ),
    },
    {
        accessorKey: 'subject_type',
        header: 'Objek',
        enableSorting: false,
        cell: (info) => labelSubjectType(info.getValue()),
    },
    {
        accessorKey: 'event',
        header: 'Event',
        cell: (info) => info.getValue() || '-',
    },
    {
        accessorKey: 'created_at',
        header: 'Waktu',
        cell: (info) => formatDateTime(info.getValue()),
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: (info) => h(
            BaseButton,
            {
                variant: 'secondary',
                iconOnly: true,
                title: 'Lihat detail aktivitas',
                'aria-label': 'Lihat detail aktivitas',
                onClick: () => openLogDetail(info.row.original),
            },
            () => h(IconEye, { size: 16 }),
        ),
    },
];
</script>

<template>
    <Head :title="pageTitle" />
    <TataLetakDasbor
        :title="pageTitle"
        :subtitle="pageSubtitle"
        :back-href="backHref"
        back-label="Kembali ke Daftar Pengguna"
    >
        <BaseCard v-if="isDetail && penggunaTerpilih" class="mb-4">
            <div class="flex flex-wrap items-center gap-3">
                <BaseIconBadge :size="44">
                    <IconUser :size="18" />
                </BaseIconBadge>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-title-lg font-semibold text-text-heading">
                        {{ penggunaTerpilih.name }}
                    </p>
                    <p class="truncate text-label-md text-text-muted">
                        {{ penggunaTerpilih.email }}
                    </p>
                </div>
                <BaseBadge variant="neutral">
                    {{ logs.total }} aktivitas
                </BaseBadge>
            </div>
        </BaseCard>

        <AppDataTable
            v-if="!isDetail"
            table-key="catatan-aktivitas-pengguna"
            :data="pengguna.data"
            :columns="penggunaColumns"
            title="Daftar Pengguna"
            searchable
            search-placeholder="Cari nama atau email..."
            server-side
            :server-total-rows="pengguna.total"
            :reload-only="['pengguna']"
            :page-size="10"
            :page-size-options="[10, 25, 50, 100]"
            empty-message="Belum ada pengguna dengan aktivitas."
        />

        <AppDataTable
            v-else
            :table-key="`catatan-aktivitas-log-${penggunaTerpilih?.id || 'pengguna'}`"
            :data="logs.data"
            :columns="logColumns"
            title="Log Aktivitas"
            searchable
            search-placeholder="Cari aktivitas..."
            server-side
            :server-total-rows="logs.total"
            :reload-only="['logs', 'penggunaTerpilih']"
            :filters="logFilters"
            :initial-filters="initialLogFilters"
            :page-size="25"
            :page-size-options="[10, 25, 50, 100]"
            empty-message="Tidak ada log aktivitas untuk pengguna ini."
        />

        <BaseModal :show="showLogDetail" max-width="3xl" @close="closeLogDetail">
            <BaseModalHeader>
                <div class="px-6 py-4 text-title-lg font-semibold text-text-heading">
                    Detail Aktivitas
                </div>
            </BaseModalHeader>
            <div v-if="selectedLog" class="space-y-4 p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-label-md text-text-muted">Aktivitas</p>
                        <p class="mt-1 text-body-md text-text-body">{{ aktivitasLabel(selectedLog) }}</p>
                    </div>
                    <div>
                        <p class="text-label-md text-text-muted">Waktu</p>
                        <p class="mt-1 text-body-md text-text-body">{{ formatDateTime(selectedLog.created_at) }}</p>
                    </div>
                    <div>
                        <p class="text-label-md text-text-muted">Event</p>
                        <code class="mt-1 block break-all text-label-md text-text-body">{{ selectedLog.event || '-' }}</code>
                    </div>
                    <div>
                        <p class="text-label-md text-text-muted">Objek</p>
                        <p class="mt-1 text-body-md text-text-body">{{ labelSubjectType(selectedLog.subject_type) }}</p>
                        <code v-if="selectedLog.subject_id" class="mt-1 block break-all text-label-md text-text-muted">
                            {{ selectedLog.subject_id }}
                        </code>
                    </div>
                </div>
                <div>
                    <p class="text-label-md text-text-muted">Detail Perubahan</p>
                    <pre class="mt-1 max-h-72 overflow-auto rounded-xl border border-outline-variant/40 bg-surface-container-low p-3 text-label-md text-text-body">{{ formatProperties(selectedLog.properties) }}</pre>
                </div>
            </div>
            <BaseModalFooter>
                <div class="flex justify-end border-t border-outline-variant/40 px-6 py-4">
                    <BaseButton variant="secondary" size="sm" @click="closeLogDetail">Tutup</BaseButton>
                </div>
            </BaseModalFooter>
        </BaseModal>
    </TataLetakDasbor>
</template>
