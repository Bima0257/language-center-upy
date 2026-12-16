<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, h, ref } from 'vue';
import { IconEdit } from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import FormNilaiOfflineModal from '@/Pages/Admin/NilaiOffline/Components/FormNilaiOfflineModal.vue';
import ProgramTesSummaryTable from '@/Pages/Admin/NilaiOffline/Components/ProgramTesSummaryTable.vue';

const props = defineProps({
    pendaftaranUjian: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
    ringkasanProgramTes: { type: Array, default: () => [] },
    programTesTerpilih: { type: Object, default: null },
    programTesTerpilihId: { type: [String, null], default: null },
    ujian: { type: Array, default: () => [] },
});

const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const canInput = computed(() => userPermissions.value.includes('admin.nilai-offline.simpan'));
const canMassal = computed(() => userPermissions.value.includes('admin.nilai-offline.massal'));

const showModal = ref(false);
const selectedPendaftaran = ref(null);
const programTesFilter = computed(() => props.programTesTerpilihId || '');

const tableFilters = computed(() => [
    {
        key: 'status_nilai',
        label: 'Status Nilai',
        options: [
            { value: 'belum', label: 'Belum diinput' },
            { value: 'sudah', label: 'Sudah diinput' },
        ],
    },
    {
        key: 'ujian_id',
        label: 'Ujian',
        options: props.ujian,
    },
]);

const initialFilters = computed(() => ({
    status_nilai: props.filters.status_nilai || undefined,
    ujian_id: props.filters.f_ujian_id || undefined,
}));

function programTesUrl(programTesId) {
    return route('admin.nilai-offline.daftar', { program_tes_id: programTesId });
}

function formatDate(value) {
    if (!value) return '-';

    return new Date(`${String(value).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatTimeRange(jadwal) {
    const mulai = jadwal?.waktu_mulai?.substring(0, 5) || '-';
    const selesai = jadwal?.waktu_selesai?.substring(0, 5) || '-';

    return `${mulai} - ${selesai} WIB`;
}

function openNilai(pendaftaran) {
    if (!canInput.value) return;

    selectedPendaftaran.value = pendaftaran;
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
}

function bukaMassal() {
    const parameter = { program_tes_id: programTesFilter.value };

    if (props.filters?.f_ujian_id) {
        parameter.f_ujian_id = props.filters.f_ujian_id;
    }

    router.visit(route('admin.nilai-offline.massal', parameter));
}

const columns = computed(() => [
    {
        id: 'peserta',
        header: 'Peserta',
        enableSorting: false,
        cell: info => {
            const pengguna = info.row.original.pengguna;

            return h('div', [
                h('p', { class: 'font-semibold text-text-heading' }, pengguna?.name || '-'),
                h('p', { class: 'text-label-md text-text-muted' }, pengguna?.email || '-'),
                h(
                    'p',
                    { class: 'text-label-md text-text-muted' },
                    pengguna?.nomor_identitas ? `Identitas: ${pengguna.nomor_identitas}` : '',
                ),
            ]);
        },
    },
    {
        id: 'ujian',
        header: 'Ujian',
        enableSorting: false,
        cell: info => {
            const ujian = info.row.original.ujian;

            return h('div', [
                h('p', { class: 'font-medium text-text-heading' }, ujian?.judul || '-'),
                h('p', { class: 'text-label-md text-text-muted' }, ujian?.program_tes || '-'),
            ]);
        },
    },
    {
        id: 'jadwal',
        header: 'Jadwal',
        enableSorting: false,
        cell: info => {
            const jadwal = info.row.original.jadwal;

            return h('div', [
                h('p', { class: 'text-body-md text-text-body' }, formatDate(jadwal?.tanggal)),
                h('p', { class: 'text-label-md text-text-muted' }, formatTimeRange(jadwal)),
            ]);
        },
    },
    {
        id: 'nilai',
        header: 'Nilai',
        enableSorting: false,
        cell: info => {
            const sesi = info.row.original.sesi;

            if (sesi === null) {
                return h(BaseBadge, { variant: 'neutral' }, () => 'Belum diinput');
            }

            return h('div', [
                h(
                    'p',
                    { class: 'font-semibold text-text-heading' },
                    `${sesi.skor_total ?? '-'} / ${sesi.skor_total_maksimum ?? '-'}`,
                ),
                h(
                    'p',
                    { class: 'text-label-md text-text-muted' },
                    [sesi.tingkat_cefr, sesi.label_tingkat].filter(Boolean).join(' · ') || '-',
                ),
                h(
                    BaseBadge,
                    { variant: sesi.lulus ? 'success' : 'danger' },
                    () => (sesi.lulus ? 'Lulus' : 'Tidak Lulus'),
                ),
            ]);
        },
    },
    {
        id: 'sertifikat',
        header: 'Sertifikat',
        enableSorting: false,
        cell: info => {
            const sertifikat = info.row.original.sertifikat;

            if (sertifikat === null) {
                return h('p', { class: 'text-label-md text-text-muted' }, '-');
            }

            return h('div', [
                h('p', { class: 'font-mono text-label-md font-medium text-text-heading' }, sertifikat.nomor_sertifikat),
                h(
                    BaseBadge,
                    { variant: sertifikat.status === 'aktif' ? 'success' : 'danger' },
                    () => (sertifikat.status === 'aktif' ? 'Aktif' : 'Dicabut'),
                ),
            ]);
        },
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: info => {
            if (!canInput.value) {
                return h('span', { class: 'text-label-md text-text-muted' }, '-');
            }

            const pendaftaran = info.row.original;
            const label = pendaftaran.sesi === null ? 'Input nilai' : 'Ubah nilai';

            return h(
                BaseButton,
                {
                    variant: 'secondary',
                    iconOnly: true,
                    title: pendaftaran.bisa_dinilai ? label : pendaftaran.alasan_tidak_bisa,
                    'aria-label': pendaftaran.bisa_dinilai ? label : pendaftaran.alasan_tidak_bisa,
                    disabled: !pendaftaran.bisa_dinilai,
                    onClick: () => pendaftaran.bisa_dinilai && openNilai(pendaftaran),
                },
                () => h(IconEdit, { size: 16 }),
            );
        },
    },
]);
</script>

<template>
    <Head :title="programTesTerpilih ? `Nilai Offline - ${programTesTerpilih.nama}` : 'Nilai Offline'" />
    <TataLetakDasbor
        :title="programTesTerpilih ? `Nilai Offline - ${programTesTerpilih.nama}` : 'Nilai Offline'"
        :subtitle="programTesTerpilih
            ? 'Input nilai peserta ujian offline pada program tes ini'
            : 'Pilih program tes untuk melihat peserta ujian offline'"
        :back-href="programTesFilter ? route('admin.nilai-offline.daftar') : null"
    >
        <template v-if="!programTesFilter">
            <ProgramTesSummaryTable
                :ringkasan-program-tes="ringkasanProgramTes"
                :detail-url="programTesUrl"
            />
        </template>

        <template v-else>
            <AppDataTable
                :key="`admin-nilai-offline-${programTesFilter}`"
                :table-key="`admin-nilai-offline-${programTesFilter}`"
                :data="pendaftaranUjian?.data ?? []"
                :columns="columns"
                :filters="tableFilters"
                :initial-filters="initialFilters"
                title="Peserta Ujian Offline"
                searchable
                search-placeholder="Cari nama, email, atau identitas peserta..."
                server-side
                :server-total-rows="pendaftaranUjian?.total ?? 0"
                :reload-only="['pendaftaranUjian', 'filters']"
                :page-size="Number(pendaftaranUjian?.per_page) || 15"
                :page-size-options="[15, 25, 50, 100]"
                empty-message="Belum ada peserta ujian offline yang siap dinilai."
            >
                <template v-if="canMassal" #actions>
                    <BaseButton size="sm" variant="secondary" @click="bukaMassal">
                        <IconEdit :size="16" />
                        Input Nilai Massal
                    </BaseButton>
                </template>
            </AppDataTable>
        </template>

        <FormNilaiOfflineModal
            :show="showModal"
            :pendaftaran="selectedPendaftaran"
            :can-input="canInput"
            @close="closeModal"
        />
    </TataLetakDasbor>
</template>
