<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, h, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import { IconBan, IconEye, IconPlus, IconPrinter } from '@tabler/icons-vue';
import CabutSertifikatModal from './Components/CabutSertifikatModal.vue';
import PratinjauLayoutSertifikatModal from './Components/PratinjauLayoutSertifikatModal.vue';
import ProgramTesSummaryTable from './Components/ProgramTesSummaryTable.vue';
import TerbitkanSertifikatModal from './Components/TerbitkanSertifikatModal.vue';

const props = defineProps({
    sertifikat: { type: Object, default: () => ({ data: [], total: 0, per_page: 10 }) },
    filters: { type: Object, default: () => ({}) },
    ringkasanProgramTes: { type: Array, default: () => [] },
    programTesTerpilih: { type: Object, default: null },
    programTesTerpilihId: { type: [String, null], default: null },
    ujian: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    sesiLulus: { type: Array, default: () => [] },
    today: { type: String, default: '' },
});

const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const canIssue = computed(() => userPermissions.value.includes('admin.sertifikat.simpan'));
const canPrint = computed(() => userPermissions.value.includes('admin.sertifikat.cetak'));
const canRevoke = computed(() => userPermissions.value.includes('admin.sertifikat.cabut'));
const today = computed(() => props.today || todayDateOnly());
const programTesFilter = computed(() => props.programTesTerpilihId || '');
const backHref = computed(() => (
    programTesFilter.value ? route('admin.sertifikat.daftar') : null
));

function programTesUrl(programTesId) {
    return `${route('admin.sertifikat.daftar')}?program_tes_id=${encodeURIComponent(programTesId)}`;
}

const showCabutModal = ref(false);
const showPratinjauLayout = ref(false);
const showTerbitkanModal = ref(false);
const sertifikatDicabut = ref(null);

const tableFilters = [
    {
        key: 'status',
        label: 'Status',
        options: props.statuses,
    },
    {
        key: 'ujian_id',
        label: 'Ujian',
        options: props.ujian,
    },
];

const initialFilters = {
    status: props.filters.f_status || undefined,
    ujian_id: props.filters.f_ujian_id || undefined,
};

function formatDate(value) {
    if (!value) return '-';

    const tanggal = String(value).slice(0, 10);

    return new Date(`${tanggal}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function todayDateOnly() {
    const now = new Date();
    const bulan = String(now.getMonth() + 1).padStart(2, '0');
    const hari = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${bulan}-${hari}`;
}

function statusSertifikat(cert) {
    if (cert.status === 'dicabut') {
        return { label: 'Dicabut', variant: 'danger' };
    }

    const aktif = String(cert.berlaku_hingga || '').slice(0, 10) >= today.value;

    return { label: aktif ? 'Aktif' : 'Kadaluarsa', variant: aktif ? 'success' : 'danger' };
}

function bukaCabut(cert) {
    if (!canRevoke.value) return;

    sertifikatDicabut.value = cert;
    showCabutModal.value = true;
}

const columns = computed(() => [
    {
        accessorKey: 'nomor_sertifikat',
        header: 'No. Sertifikat',
        cell: info => h(
            'p',
            { class: 'font-mono text-label-md font-medium text-text-heading' },
            info.getValue(),
        ),
    },
    {
        id: 'peserta',
        header: 'Peserta',
        enableSorting: false,
        cell: info => {
            const pengguna = info.row.original.sesi_ujian?.pengguna;

            return h('div', [
                h('p', { class: 'font-medium text-text-heading' }, pengguna?.name || '-'),
                h('p', { class: 'text-text-muted text-label-md' }, pengguna?.email || ''),
            ]);
        },
    },
    {
        id: 'ujian',
        header: 'Ujian',
        enableSorting: false,
        cell: info => {
            const sesi = info.row.original.sesi_ujian;

            return h(
                'p',
                { class: 'text-body-md text-text-body' },
                sesi?.ujian?.judul || sesi?.slot_ujian?.periode_ujian?.ujian?.judul || '-',
            );
        },
    },
    {
        accessorKey: 'diterbitkan_pada',
        header: 'Terbit',
        cell: info => formatDate(info.getValue()),
    },
    {
        accessorKey: 'berlaku_hingga',
        header: 'Berlaku Hingga',
        cell: info => formatDate(info.getValue()),
    },
    {
        id: 'status',
        header: 'Status',
        enableSorting: false,
        cell: info => {
            const status = statusSertifikat(info.row.original);

            return h(
                BaseBadge,
                { variant: status.variant },
                () => status.label,
            );
        },
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: info => {
            const actions = [];

            if (canPrint.value) {
                actions.push(h(
                    BaseButton,
                    {
                        variant: 'secondary',
                        iconOnly: true,
                        href: route('admin.sertifikat.cetak', info.row.original.id),
                        title: 'Cetak sertifikat',
                        'aria-label': 'Cetak sertifikat',
                    },
                    () => h(IconPrinter, { size: 16 }),
                ));
            }

            if (canRevoke.value) {
                actions.push(h(
                    BaseButton,
                    {
                        variant: 'danger',
                        iconOnly: true,
                        title: info.row.original.status === 'dicabut' ? 'Sertifikat sudah dicabut' : 'Cabut sertifikat',
                        'aria-label': 'Cabut sertifikat',
                        disabled: info.row.original.status === 'dicabut',
                        onClick: () => info.row.original.status !== 'dicabut' && bukaCabut(info.row.original),
                    },
                    () => h(IconBan, { size: 16 }),
                ));
            }

            return h('div', { class: 'flex items-center justify-center gap-1' }, actions);
        },
    },
]);
</script>

<template>
    <Head :title="programTesTerpilih ? `Sertifikat - ${programTesTerpilih.nama}` : 'Sertifikat'" />
    <TataLetakDasbor
        :title="programTesTerpilih ? `Sertifikat - ${programTesTerpilih.nama}` : 'Daftar Sertifikat'"
        :subtitle="programTesTerpilih
            ? 'Kelola sertifikat yang telah diterbitkan'
            : 'Pilih program tes untuk melihat sertifikat'"
        :back-href="backHref"
    >
        <ProgramTesSummaryTable
            v-if="!programTesFilter"
            table-key="admin-sertifikat-program-tes"
            :ringkasan-program-tes="ringkasanProgramTes"
            :detail-url="programTesUrl"
        />

        <template v-else>
        <AppDataTable
            :key="`admin-sertifikat-${programTesFilter}`"
            :table-key="`admin-sertifikat-${programTesFilter}`"
            :data="sertifikat.data"
            :columns="columns"
            title="Daftar Sertifikat"
            searchable
            search-placeholder="Cari nomor sertifikat, peserta, atau ujian..."
            server-side
            :server-total-rows="sertifikat.total"
            :reload-only="['sertifikat', 'filters']"
            :filters="tableFilters"
            :initial-filters="initialFilters"
            :page-size="Number(sertifikat.per_page) || 10"
            :page-size-options="[10, 25, 50, 100]"
            empty-message="Belum ada sertifikat yang diterbitkan."
        >
            <template #actions>
                <BaseButton
                    v-if="canIssue"
                    type="button"
                    variant="primary"
                    size="sm"
                    @click="showTerbitkanModal = true"
                >
                    <IconPlus :size="16" />
                    Terbitkan Sertifikat
                </BaseButton>
                <BaseButton
                    type="button"
                    variant="secondary"
                    size="sm"
                    @click="showPratinjauLayout = true"
                >
                    <IconEye :size="16" />
                    Pratinjau Layout
                </BaseButton>
            </template>
        </AppDataTable>

        <PratinjauLayoutSertifikatModal
            :show="showPratinjauLayout"
            @close="showPratinjauLayout = false"
        />

        <TerbitkanSertifikatModal
            :show="showTerbitkanModal"
            :sesi-lulus="sesiLulus"
            @close="showTerbitkanModal = false"
        />

        <CabutSertifikatModal
            :show="showCabutModal"
            :sertifikat="sertifikatDicabut"
            :can-revoke="canRevoke"
            @close="showCabutModal = false"
        />
        </template>
    </TataLetakDasbor>
</template>
