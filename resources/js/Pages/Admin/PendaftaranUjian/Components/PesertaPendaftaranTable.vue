<script setup>
import { computed, h, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCountBadge from '@/Components/Base/BaseCountBadge.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import BaseInfoField from '@/Components/Base/BaseInfoField.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import { IconBan, IconCheck, IconEye, IconHistory, IconLockOpen, IconX } from '@tabler/icons-vue';
import { statusPendaftaranLabel, statusPendaftaranOptions, statusPendaftaranVariant } from '@/constants/statusPendaftaran';
import { jenisPesertaIdentitasLabel } from '@/constants/jenisPeserta';
import DetailPesertaPendaftaranModal from '@/Pages/Admin/PendaftaranUjian/Components/DetailPesertaPendaftaranModal.vue';
import RiwayatUjianPesertaModal from '@/Pages/Admin/PendaftaranUjian/Components/RiwayatUjianPesertaModal.vue';

const props = defineProps({
    pendaftaranUjian: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    tableFilters: { type: Array, default: () => [] },
    tableKey: { type: String, required: true },
    ujianId: { type: String, required: true },
    title: { type: String, default: 'Daftar Peserta' },
    searchPlaceholder: { type: String, default: 'Cari nama, email, atau identitas...' },
    showExamContext: { type: Boolean, default: false },
    showApprovalActions: { type: Boolean, default: false },
    emptyMessage: { type: String, default: 'Tidak ada data.' },
});

const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const punyaIzin = (nama) => userPermissions.value.includes(nama);
const canViewRiwayat = computed(() => punyaIzin('admin.pendaftaran-ujian.riwayat-peserta'));
const canApprove = computed(() => punyaIzin('admin.pendaftaran-ujian.setujui'));
const canReject = computed(() => punyaIzin('admin.pendaftaran-ujian.tolak'));
const canCancel = computed(() => punyaIzin('admin.pendaftaran-ujian.batalkan'));
const canBukaHangus = computed(() => punyaIzin('admin.pendaftaran-ujian.buka-hangus'));
const showReviewModal = ref(false);
const showDetailModal = ref(false);
const showRiwayatModal = ref(false);
const reviewAction = ref('');
const reviewing = ref(null);
const reviewAllPending = ref(false);
const detailPendaftaran = ref(null);
const riwayatPengguna = ref(null);
const reviewForm = useForm({ catatan_admin: '', ujian_id: '' });

const resolvedTableFilters = computed(() => {
    if (props.tableFilters.some(filter => filter.key === 'status')) {
        return props.tableFilters;
    }

    return [
        ...props.tableFilters,
        {
            key: 'status',
            label: 'Status',
            options: statusPendaftaranOptions,
            hidden: true,
        },
    ];
});

const initialFilters = computed(() => {
    const keys = resolvedTableFilters.value.map(filter => filter.key);

    return Object.fromEntries(
        keys
            .filter(key => props.filters?.[key])
            .map(key => [key, props.filters[key]]),
    );
});

const pendingTotal = computed(() => Number(props.pendaftaranUjian.total) || 0);

const reviewPengguna = computed(() => reviewing.value?.pengguna ?? null);
const reviewSlot = computed(() => reviewing.value?.slot_ujian ?? null);
const reviewExam = computed(() => reviewSlot.value?.periode_ujian?.ujian ?? null);

function formatDate(value) {
    return value
        ? new Date(value).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        })
        : '-';
}

function formatTimeRange(slot) {
    const mulai = slot?.waktu_mulai?.substring(0, 5) || '-';
    const selesai = slot?.waktu_selesai?.substring(0, 5) || '-';

    return `${mulai} - ${selesai}`;
}

const canBulkReview = computed(() => (
    props.showApprovalActions
    && props.filters?.status === 'pending'
    && !props.filters?.search
    && pendingTotal.value > 0
));

const canBulkApprove = computed(() => canBulkReview.value && punyaIzin('admin.pendaftaran-ujian.bulk-setujui-semua'));
const canBulkReject = computed(() => canBulkReview.value && punyaIzin('admin.pendaftaran-ujian.bulk-tolak-semua'));

const reviewTitle = computed(() => {
    if (reviewAllPending.value) {
        return reviewAction.value === 'setujui'
            ? 'Setujui semua pendaftaran pending'
            : 'Tolak semua pendaftaran pending';
    }

    return {
        setujui: 'Setujui pendaftaran',
        tolak: 'Tolak pendaftaran',
        batalkan: 'Batalkan pendaftaran',
        'buka-hangus': 'Buka status hangus',
    }[reviewAction.value] || 'Tinjau pendaftaran';
});

const reviewDescription = computed(() => {
    if (reviewAllPending.value) {
        return reviewAction.value === 'setujui'
            ? `${pendingTotal.value} peserta pending akan disetujui sekaligus.`
            : `${pendingTotal.value} peserta pending akan ditolak sekaligus. Catatan admin wajib diisi.`;
    }

    return {
        setujui: 'Pastikan data pendaftaran sudah sesuai sebelum disetujui.',
        tolak: 'Pendaftaran akan ditolak. Catatan di bawah dapat dilihat oleh peserta.',
        batalkan: 'Pendaftaran akan dibatalkan. Catatan di bawah dapat dilihat oleh peserta.',
        'buka-hangus': 'Status hangus akan dibuka dan pendaftaran menjadi dibatalkan. Catatan admin dapat dilihat oleh peserta.',
    }[reviewAction.value] || '';
});

const reviewSubmitLabel = computed(() => {
    if (reviewAllPending.value) {
        return reviewAction.value === 'setujui'
            ? `Setujui ${pendingTotal.value}`
            : `Tolak ${pendingTotal.value}`;
    }

    return {
        setujui: 'Setujui',
        tolak: 'Tolak',
        batalkan: 'Batalkan',
        'buka-hangus': 'Buka status hangus',
    }[reviewAction.value] || 'Simpan';
});

const reviewStatus = computed(() => reviewing.value?.status || 'pending');
const showCatatan = computed(() => ['tolak', 'batalkan', 'buka-hangus'].includes(reviewAction.value));
const catatanWajib = computed(() => reviewAllPending.value && reviewAction.value === 'tolak');
const catatanLabel = computed(() => (catatanWajib.value ? 'Catatan admin *' : 'Catatan admin (Opsional)'));
const reviewButtonVariant = computed(() => {
    if (reviewAction.value === 'setujui') return 'success';
    if (reviewAction.value === 'buka-hangus') return 'secondary';

    return 'danger';
});

function openDetail(pendaftaran) {
    detailPendaftaran.value = pendaftaran;
    showDetailModal.value = true;
}

function closeDetail() {
    showDetailModal.value = false;
}

function openRiwayat(pendaftaran) {
    if (!canViewRiwayat.value) return;

    riwayatPengguna.value = pendaftaran.pengguna;
    showRiwayatModal.value = true;
}

function closeRiwayat() {
    showRiwayatModal.value = false;
}

function detailAction(pendaftaran) {
    return h(
        BaseButton,
        {
            variant: 'secondary',
            iconOnly: true,
            title: 'Detail pendaftaran',
            'aria-label': 'Detail pendaftaran',
            onClick: () => openDetail(pendaftaran),
        },
        () => h(IconEye, { size: 16 }),
    );
}

function izinAksi(action) {
    return {
        setujui: canApprove.value,
        tolak: canReject.value,
        batalkan: canCancel.value,
        'buka-hangus': canBukaHangus.value,
    }[action] ?? false;
}

function openReview(pendaftaran, action) {
    if (!izinAksi(action)) return;
    if (action === 'setujui' && !pendaftaran.lokasi_bukti_pembayaran) return;

    reviewing.value = pendaftaran;
    reviewAction.value = action;
    reviewAllPending.value = false;
    reviewForm.reset();
    reviewForm.clearErrors();
    reviewForm.ujian_id = props.ujianId;
    showReviewModal.value = true;
}

function openApproveAll() {
    if (!canBulkApprove.value) return;

    reviewing.value = null;
    reviewAction.value = 'setujui';
    reviewAllPending.value = true;
    reviewForm.reset();
    reviewForm.clearErrors();
    reviewForm.ujian_id = props.ujianId;
    showReviewModal.value = true;
}

function openRejectAll() {
    if (!canBulkReject.value) return;

    reviewing.value = null;
    reviewAction.value = 'tolak';
    reviewAllPending.value = true;
    reviewForm.reset();
    reviewForm.clearErrors();
    reviewForm.ujian_id = props.ujianId;
    showReviewModal.value = true;
}

function closeReview() {
    showReviewModal.value = false;
}

function submitReview() {
    if (reviewAllPending.value) {
        if (reviewAction.value === 'setujui' && !canBulkApprove.value) return;
        if (reviewAction.value === 'tolak' && !canBulkReject.value) return;

        const routeName = reviewAction.value === 'setujui'
            ? 'admin.pendaftaran-ujian.bulk-setujui-semua'
            : 'admin.pendaftaran-ujian.bulk-tolak-semua';

        reviewForm
            .transform((data) => {
                return reviewAction.value === 'setujui'
                    ? { ujian_id: data.ujian_id }
                    : { ujian_id: data.ujian_id, catatan_admin: data.catatan_admin };
            })
            .patch(route(routeName), {
                preserveScroll: true,
                onSuccess: closeReview,
            });

        return;
    }

    if (!reviewing.value || !izinAksi(reviewAction.value)) return;

    const routeName = `admin.pendaftaran-ujian.${reviewAction.value}`;

    reviewForm
        .transform((data) => {
            if (reviewAction.value === 'setujui') return {};

            return { catatan_admin: data.catatan_admin };
        })
        .patch(route(routeName, reviewing.value.id), {
            preserveScroll: true,
            onSuccess: closeReview,
        });
}

const columns = computed(() => [
    {
        accessorKey: 'pengguna',
        header: 'Peserta',
        enableSorting: false,
        cell: info => {
            const pengguna = info.row.original.pengguna;

            return h('div', [
                h('p', { class: 'font-semibold text-text-heading' }, pengguna?.name || '-'),
                h('p', { class: 'text-label-md text-text-muted' }, pengguna?.email || '-'),
            ]);
        },
    },
    {
        id: 'identitas',
        header: 'Identitas',
        enableSorting: false,
        cell: info => {
            const profil = info.row.original.pengguna?.profil_peserta;
            const jenis = profil?.jenis_peserta;
            const label = jenisPesertaIdentitasLabel[jenis] || 'Identitas';

            return h(
                'p',
                { class: 'text-body-md text-text-body' },
                `${label}: ${profil?.nomor_identitas || '-'}`,
            );
        },
    },
    {
        accessorKey: 'status',
        header: 'Status',
        enableSorting: false,
        cell: info => h(
            BaseBadge,
            { variant: statusPendaftaranVariant(info.getValue()) },
            () => statusPendaftaranLabel(info.getValue()),
        ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => {
            const pendaftaran = info.row.original;
            const actions = [];

            if (canViewRiwayat.value) {
                actions.push(
                    h(
                        BaseButton,
                        {
                            variant: 'secondary',
                            iconOnly: true,
                            title: 'Riwayat ujian',
                            'aria-label': 'Riwayat ujian peserta',
                            onClick: () => openRiwayat(pendaftaran),
                        },
                        () => h(IconHistory, { size: 16 }),
                    ),
                );
            }

            if (pendaftaran.status === 'pending') {
                if (props.showApprovalActions) {
                    if (canApprove.value) {
                        const adaBukti = Boolean(pendaftaran.lokasi_bukti_pembayaran);

                        actions.push(
                            h(
                                BaseButton,
                                {
                                    variant: 'success',
                                    iconOnly: true,
                                    title: adaBukti ? 'Setujui' : 'Bukti pembayaran belum diunggah',
                                    'aria-label': adaBukti ? 'Setujui pendaftaran' : 'Bukti pembayaran belum diunggah',
                                    disabled: !adaBukti,
                                    onClick: () => openReview(pendaftaran, 'setujui'),
                                },
                                () => h(IconCheck, { size: 16 }),
                            ),
                        );
                    }

                    if (canReject.value) {
                        actions.push(
                            h(
                                BaseButton,
                                {
                                    variant: 'danger',
                                    iconOnly: true,
                                    title: 'Tolak',
                                    'aria-label': 'Tolak pendaftaran',
                                    onClick: () => openReview(pendaftaran, 'tolak'),
                                },
                                () => h(IconX, { size: 16 }),
                            ),
                        );
                    }
                }

                actions.push(detailAction(pendaftaran));
            } else if (pendaftaran.status === 'approved') {
                actions.push(detailAction(pendaftaran));

                if (props.showApprovalActions && canCancel.value) {
                    actions.push(
                        h(
                            BaseButton,
                            {
                                variant: 'danger',
                                iconOnly: true,
                                title: 'Batalkan',
                                'aria-label': 'Batalkan pendaftaran',
                                onClick: () => openReview(pendaftaran, 'batalkan'),
                            },
                            () => h(IconBan, { size: 16 }),
                        ),
                    );
                }
            } else if (pendaftaran.status === 'expired') {
                actions.push(detailAction(pendaftaran));

                if (props.showApprovalActions && canBukaHangus.value) {
                    actions.push(
                        h(
                            BaseButton,
                            {
                                variant: 'secondary',
                                iconOnly: true,
                                title: 'Buka status hangus',
                                'aria-label': 'Buka status hangus',
                                onClick: () => openReview(pendaftaran, 'buka-hangus'),
                            },
                            () => h(IconLockOpen, { size: 16 }),
                        ),
                    );
                }
            } else {
                actions.push(detailAction(pendaftaran));
            }

            return h('div', { class: 'flex items-center justify-center gap-1' }, actions);
        },
    },
]);

</script>

<template>
    <AppDataTable
        :table-key="tableKey"
        :data="pendaftaranUjian.data"
        :columns="columns"
        :page-size="Number(pendaftaranUjian.per_page) || 15"
        :page-size-options="[15, 25, 50, 100]"
        :filters="resolvedTableFilters"
        :initial-filters="initialFilters"
        server-side
        :server-total-rows="pendaftaranUjian.total ?? 0"
        :reload-only="['pendaftaranUjian', 'filters']"
        searchable
        :search-placeholder="searchPlaceholder"
        :title="title"
        :empty-message="emptyMessage"
    >
        <template #toolbar-end>
            <BaseButton
                v-if="canBulkApprove"
                size="sm"
                variant="success"
                @click="openApproveAll"
            >
                <IconCheck :size="16" /> Setujui semua
                <BaseCountBadge :count="pendingTotal" tone="success" />
            </BaseButton>
            <BaseButton
                v-if="canBulkReject"
                size="sm"
                variant="danger"
                @click="openRejectAll"
            >
                <IconX :size="16" /> Tolak semua
                <BaseCountBadge :count="pendingTotal" />
            </BaseButton>
        </template>
    </AppDataTable>

    <BaseModal
        :show="showReviewModal"
        max-width="3xl"
        aria-labelledby="registration-review-title"
        aria-describedby="registration-review-description"
        @close="closeReview"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start justify-between gap-4 px-6 py-4">
                    <div class="min-w-0">
                        <h2 id="registration-review-title" class="text-title-lg font-semibold text-text-heading">
                            {{ reviewTitle }}
                        </h2>
                        <p id="registration-review-description" class="mt-1 text-body-md text-text-muted">
                            {{ reviewDescription }}
                        </p>
                    </div>
                    <BaseIconButton
                        :size="36"
                        aria-label="Tutup modal konfirmasi"
                        @click="closeReview"
                    >
                        <IconX :size="20" />
                    </BaseIconButton>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <div class="space-y-4 px-6 pb-6 pt-5">
                <div
                    v-if="reviewAllPending"
                    class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest px-4 py-3.5"
                >
                    <p class="text-title-md font-semibold text-text-heading">
                        {{ pendingTotal }} peserta pending
                    </p>
                    <p class="mt-1 text-body-md text-text-muted">
                        {{ reviewAction === 'setujui'
                            ? 'Semua pendaftaran pending pada ujian ini akan disetujui sekaligus.'
                            : 'Semua pendaftaran pending pada ujian ini akan ditolak sekaligus.' }}
                    </p>
                </div>

                <div
                    v-else
                    class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest px-4 py-3.5"
                >
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="truncate text-title-md font-semibold text-text-heading">
                                {{ reviewPengguna?.name || '-' }}
                            </p>
                            <p class="mt-0.5 truncate text-label-md text-text-muted">
                                {{ reviewPengguna?.email || '-' }}
                            </p>
                        </div>
                        <BaseBadge :variant="statusPendaftaranVariant(reviewStatus)">
                            {{ statusPendaftaranLabel(reviewStatus) }}
                        </BaseBadge>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <BaseInfoField
                            v-if="showExamContext"
                            label="Ujian"
                            :value="reviewExam?.judul || '-'"
                        />
                        <BaseInfoField
                            label="Tanggal Ujian"
                            :value="formatDate(reviewSlot?.tanggal)"
                        />
                        <BaseInfoField
                            label="Waktu"
                            :value="formatTimeRange(reviewSlot)"
                        />
                    </div>
                </div>

                <div v-if="showCatatan" class="space-y-1.5">
                    <label class="block text-label-md font-medium text-text-heading">
                        {{ catatanLabel }}
                    </label>
                    <RichTextEditor
                        v-model="reviewForm.catatan_admin"
                        placeholder="Catatan untuk peserta..."
                        min-height="160px"
                    />
                    <p class="text-xs text-text-muted">
                        {{ catatanWajib
                            ? 'Wajib diisi dan dapat dilihat oleh peserta.'
                            : 'Opsional, dapat dilihat oleh peserta.' }}
                    </p>
                    <p v-if="reviewForm.errors.catatan_admin" class="text-xs text-error-red">
                        {{ reviewForm.errors.catatan_admin }}
                    </p>
                </div>
            </div>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex flex-wrap items-center justify-end gap-2 px-6 py-3">
                    <BaseButton variant="secondary" size="sm" type="button" @click="closeReview">
                        Batal
                    </BaseButton>
                    <BaseButton
                        :variant="reviewButtonVariant"
                        size="sm"
                        type="button"
                        :disabled="reviewForm.processing"
                        @click="submitReview"
                    >
                        {{ reviewForm.processing ? 'Memproses...' : reviewSubmitLabel }}
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>

    <DetailPesertaPendaftaranModal
        :show="showDetailModal"
        :pendaftaran="detailPendaftaran"
        :show-exam-context="showExamContext"
        @close="closeDetail"
    />

    <RiwayatUjianPesertaModal
        :show="showRiwayatModal"
        :pengguna="riwayatPengguna"
        @close="closeRiwayat"
    />
</template>
