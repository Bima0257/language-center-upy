<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, h, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseTambahData from '@/Components/Base/BaseTambahData.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import FormPeriodePendaftaranModal from '@/Pages/Admin/PendaftaranUjian/Components/FormPeriodePendaftaranModal.vue';
import DetailPeriodePendaftaranModal from '@/Pages/Admin/PendaftaranUjian/Components/DetailPeriodePendaftaranModal.vue';
import ProgramTesSummaryTable from '@/Pages/Admin/PendaftaranUjian/Components/ProgramTesSummaryTable.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { toDateInput } from '@/utils/tanggal';
import { IconEdit, IconEye, IconTrash } from '@tabler/icons-vue';

const props = defineProps({
    periodePendaftaranUjian: { type: Object, default: () => ({ data: [], links: [], total: 0, per_page: 15 }) },
    periodeUjian: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkasanProgramTes: { type: Array, default: () => [] },
    programTesTerpilih: { type: Object, default: null },
    programTesTerpilihId: { type: [String, null], default: null },
});

const confirm = useConfirm();
const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const punyaIzin = (nama) => userPermissions.value.includes(nama);
const canCreate = computed(() => punyaIzin('admin.pendaftaran-ujian.simpan'));
const canEdit = computed(() => punyaIzin('admin.pendaftaran-ujian.perbarui'));
const canDelete = computed(() => punyaIzin('admin.pendaftaran-ujian.hapus'));
const showModal = ref(false);
const creating = ref(false);
const editingPeriod = ref(null);
const showDetailModal = ref(false);
const detailPeriod = ref(null);
const programTesFilter = computed(() => props.programTesTerpilihId || '');

const form = useForm({
    periode_ujian_id: '',
    nama: '',
    tanggal_dibuka: '',
    jam_dibuka: '00:00',
    tanggal_ditutup: '',
    jam_ditutup: '23:59',
    aktif: true,
    catatan: '',
});

const editForm = useForm({
    nama: '',
    tanggal_dibuka: '',
    jam_dibuka: '',
    tanggal_ditutup: '',
    jam_ditutup: '',
    aktif: true,
    catatan: '',
});

const tableFilters = [
    {
        key: 'status',
        label: 'Status',
        options: [
            { value: 'upcoming', label: 'Akan Dibuka' },
            { value: 'open', label: 'Sedang Dibuka' },
            { value: 'closed', label: 'Ditutup' },
            { value: 'inactive', label: 'Nonaktif' },
        ],
    },
];

const tableFixedFilters = computed(() => (
    programTesFilter.value ? { program_tes_id: programTesFilter.value } : {}
));

const tableInitialFilters = computed(() => (
    props.filters.status ? { status: props.filters.status } : {}
));

function formatDate(value) {
    if (!value) return '-';

    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function formatTime(value) {
    return value ? String(value).substring(0, 5) : '-';
}

function formatDateTime(tanggal, jam) {
    return `${formatDate(tanggal)} ${formatTime(jam)}`;
}

function statusLabel(value) {
    return {
        upcoming: 'Akan Dibuka',
        open: 'Sedang Dibuka',
        closed: 'Ditutup',
        inactive: 'Nonaktif',
    }[value] || value;
}

function statusClass(value) {
    return {
        upcoming: 'bg-info-container text-on-info-container',
        open: 'bg-success-container text-on-success-container',
        closed: 'bg-warning-container text-on-warning-container',
        inactive: 'bg-neutral-container text-on-neutral-container',
    }[value] || 'bg-neutral-container text-on-neutral-container';
}

const columns = [
    {
        accessorKey: 'nama',
        header: 'Periode',
        cell: info => h('p', { class: 'font-semibold text-text-heading' }, info.getValue()),
    },
    {
        accessorKey: 'periode_ujian',
        header: 'Ujian',
        enableSorting: false,
        cell: info => h('div', [
            h('p', { class: 'text-label-md text-text-muted' }, info.row.original.periode_ujian?.ujian?.judul || '-'),
            h('p', { class: 'text-label-md text-text-muted' }, info.row.original.periode_ujian?.judul || '-'),
        ]),
    },
    {
        accessorKey: 'tanggal_dibuka',
        header: 'Pendaftaran',
        cell: info => `${formatDateTime(info.row.original.tanggal_dibuka, info.row.original.jam_dibuka)} s/d ${formatDateTime(info.row.original.tanggal_ditutup, info.row.original.jam_ditutup)}`,
    },
    {
        accessorKey: 'slot_ujian_count',
        header: 'Jadwal Ujian',
        cell: info => `${info.getValue() || 0} jadwal`,
    },
    {
        accessorKey: 'status_pendaftaran',
        header: 'Status',
        enableSorting: false,
        cell: info => h(
            'span',
            {
                class: `inline-flex rounded-full px-3 py-1 text-label-md font-medium ${statusClass(info.getValue())}`,
            },
            statusLabel(info.getValue()),
        ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => {
            const row = info.row.original;
            const tombol = [
                h(
                    BaseButton,
                    {
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Lihat detail',
                        'aria-label': 'Lihat detail',
                        onClick: () => openDetail(row),
                    },
                    () => h(IconEye, { size: 16 }),
                ),
            ];

            if (canEdit.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Ubah periode',
                        'aria-label': 'Ubah periode',
                        onClick: () => openEdit(row),
                    },
                    () => h(IconEdit, { size: 16 }),
                ));
            }

            if (canDelete.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        variant: 'danger',
                        iconOnly: true,
                        title: 'Hapus periode',
                        'aria-label': 'Hapus periode',
                        onClick: () => destroy(row),
                    },
                    () => h(IconTrash, { size: 16 }),
                ));
            }

            return h('div', { class: 'flex items-center justify-center gap-1' }, tombol);
        },
    },
];

const modalForm = computed(() => (creating.value ? form : editForm));

function programTesUrl(programTesId) {
    return `${route('admin.pendaftaran-ujian.daftar')}?program_tes_id=${encodeURIComponent(programTesId)}`;
}

function openCreate() {
    if (!canCreate.value) return;

    creating.value = true;
    editingPeriod.value = null;
    form.clearErrors();
    form.reset();
    showModal.value = true;
}

function openDetail(period) {
    detailPeriod.value = period;
    showDetailModal.value = true;
}

function closeDetail() {
    showDetailModal.value = false;
}

function editFromDetail() {
    if (!canEdit.value) return

    const period = detailPeriod.value;

    closeDetail();

    if (period) {
        openEdit(period);
    }
}

function openEdit(period) {
    if (!canEdit.value) return

    creating.value = false;
    editingPeriod.value = period;
    editForm.clearErrors();
    editForm.reset();
    editForm.nama = period.nama || '';
    editForm.tanggal_dibuka = toDateInput(period.tanggal_dibuka);
    editForm.jam_dibuka = period.jam_dibuka?.substring(0, 5) || '';
    editForm.tanggal_ditutup = toDateInput(period.tanggal_ditutup);
    editForm.jam_ditutup = period.jam_ditutup?.substring(0, 5) || '';
    editForm.aktif = !!period.aktif;
    editForm.catatan = period.catatan || '';
    showModal.value = true;
}

function submit() {
    if (creating.value) {
        if (!canCreate.value) return

        form.post(route('admin.pendaftaran-ujian.simpan'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                closeModal();
            },
        });

        return;
    }

    if (!canEdit.value || !editingPeriod.value) return

    editForm.put(route('admin.pendaftaran-ujian.perbarui', editingPeriod.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

function closeModal() {
    showModal.value = false;
}

async function destroy(period) {
    if (!canDelete.value) return
    if (!await confirm.confirm(`Hapus periode pendaftaran "${period.nama}"?`)) return;

    router.delete(route('admin.pendaftaran-ujian.hapus', period.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Periode Pendaftaran Ujian" />
    <TataLetakDasbor
        :title="programTesTerpilih ? `Periode Pendaftaran - ${programTesTerpilih.nama}` : 'Periode Pendaftaran Ujian'"
        :subtitle="programTesTerpilih ? 'Atur pembukaan pendaftaran dan jadwal ujian' : 'Pilih program tes untuk melihat periode pendaftaran'"
        :back-href="programTesFilter ? route('admin.pendaftaran-ujian.daftar') : null"
    >
        <template v-if="!programTesFilter">
            <ProgramTesSummaryTable
                table-key="admin-pendaftaran-ujian-program-tes"
                :ringkasan-program-tes="ringkasanProgramTes"
                :detail-url="programTesUrl"
            />
        </template>

        <template v-else>
            <AppDataTable
                table-key="admin-pendaftaran-ujian"
                :data="periodePendaftaranUjian.data"
                :columns="columns"
                :page-size="Number(periodePendaftaranUjian.per_page) || 15"
                :page-size-options="[15, 25, 50, 100]"
                :filters="tableFilters"
                :initial-filters="tableInitialFilters"
                :fixed-filters="tableFixedFilters"
                server-side
                :server-total-rows="periodePendaftaranUjian.total ?? 0"
                :reload-only="['periodePendaftaranUjian', 'filters']"
                searchable
                search-placeholder="Cari periode atau ujian..."
                title="Daftar Periode Pendaftaran"
            >
                <template v-if="canCreate" #actions>
                    <BaseTambahData @click="openCreate" />
                </template>
            </AppDataTable>

            <FormPeriodePendaftaranModal
                :show="showModal"
                :creating="creating"
                :form="modalForm"
                :periode-ujian="periodeUjian"
                @close="closeModal"
                @submit="submit"
            />

            <DetailPeriodePendaftaranModal
                :show="showDetailModal"
                :periode="detailPeriod"
                :can-edit="canEdit"
                @close="closeDetail"
                @edit="editFromDetail"
            />
        </template>
    </TataLetakDasbor>
</template>
