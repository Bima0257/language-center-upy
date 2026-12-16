<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import ContextSummaryTable from '@/Components/Ujian/ContextSummaryTable.vue';
import PendaftaranUjianModal from '@/Components/Ujian/PendaftaranUjianModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { formatProgramTes } from '@/constants/programTes';
import { formatTanggalWib } from '@/utils/tanggal';
import {
    bisaLanjutkanSlot,
    bisaMulaiSlot,
    sesiLainBerjalanSlot,
    sesiSudahSelesaiSlot,
    slotStatus,
    slotStatusLabel,
    statusSesiSlot,
} from '@/constants/statusSlotUjian';
import { IconCalendarEvent, IconClipboardCheck, IconClock, IconUsers } from '@tabler/icons-vue';

const props = defineProps({
    periodeUjian: { type: Array, default: () => [] },
    ringkasanProgramTes: { type: Array, default: () => [] },
    ringkasanUjian: { type: Array, default: () => [] },
    ringkasanPeriode: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ujianDenganPendaftaranAktif: { type: Array, default: () => [] },
    profil: { type: Object, default: null },
    profilLengkap: { type: Boolean, default: false },
    fakultas: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
    prodiTerkunci: { type: Boolean, default: false },
});

const confirm = useConfirm();
const showRegistrationModal = ref(false);
const selectedSlot = ref(null);

const context = computed(() => props.filters || {});

const programTesColumns = [
    {
        id: 'program_tes',
        header: 'Program Tes',
        meta: { cellClass: 'font-medium text-text-heading' },
        accessorFn: row => formatProgramTes(row),
    },
    { accessorKey: 'jumlahUjian', header: 'Ujian' },
    { accessorKey: 'jumlahPeriode', header: 'Periode' },
    { accessorKey: 'jumlahSlot', header: 'Jadwal Tersedia' },
];

const ujianColumns = [
    { accessorKey: 'judul', header: 'Ujian', meta: { cellClass: 'font-medium text-text-heading' } },
    { accessorKey: 'jumlahPeriode', header: 'Periode' },
    { accessorKey: 'jumlahSlot', header: 'Jadwal Tersedia' },
];

const periodeColumns = [
    { accessorKey: 'judul', header: 'Periode', meta: { cellClass: 'font-medium text-text-heading' } },
    {
        accessorKey: 'tanggalMulai',
        header: 'Tanggal',
        cell: info => `${formatDate(info.row.original.tanggalMulai)} - ${formatDate(info.row.original.tanggalSelesai)}`,
    },
    { accessorKey: 'jumlahSlot', header: 'Jadwal Tersedia' },
];

const pageBackUrl = computed(() => {
    const current = context.value;

    if (current.periode_ujian_id) {
        return contextUrl({
            program_tes_id: current.program_tes_id,
            ujian_id: current.ujian_id,
        });
    }

    if (current.ujian_id) {
        return contextUrl({ program_tes_id: current.program_tes_id });
    }

    if (current.program_tes_id) return contextUrl();

    return null;
});

function formatDate(date) {
    return formatTanggalWib(date);
}

function formatHari(date) {
    return formatTanggalWib(date, { weekday: 'long' });
}

function formatTime(time) {
    if (!time) return '-';
    return time.substring(0, 5);
}

function contextUrl(parameters = {}) {
    const query = new URLSearchParams();

    Object.entries(parameters).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') query.set(key, value);
    });

    const baseUrl = route('ujian.jadwal');
    const queryString = query.toString();

    return queryString ? `${baseUrl}?${queryString}` : baseUrl;
}

function navigate(parameters) {
    router.get(contextUrl(parameters), {}, { preserveState: true, replace: true });
}

function selectProgramTes(row) {
    navigate({ program_tes_id: row.id });
}

function selectUjian(row) {
    navigate({ program_tes_id: context.value.program_tes_id, ujian_id: row.id });
}

function selectPeriode(row) {
    navigate({
        program_tes_id: context.value.program_tes_id,
        ujian_id: context.value.ujian_id,
        periode_ujian_id: row.id,
    });
}

function registrationLabel(status) {
    return {
        pending: 'Menunggu verifikasi',
        approved: 'Terdaftar',
        rejected: 'Ditolak',
        cancelled: 'Dibatalkan',
    }[status] || '';
}

function registrationClass(status) {
    return {
        pending: 'bg-warning-container text-on-warning-container',
        approved: 'bg-success-container text-on-success-container',
        rejected: 'bg-error-container text-on-error-container',
        cancelled: 'bg-neutral-container text-on-neutral-container',
    }[status] || '';
}

function labelSesi(slotUjian) {
    if (statusSesiSlot(slotUjian) === 'terminated') {
        return 'Ujian Dihentikan';
    }

    return 'Selesai';
}

function registrationWindowLabel(status) {
    return {
        upcoming: 'Pendaftaran akan dibuka',
        open: 'Pendaftaran dibuka',
        closed: 'Pendaftaran ditutup',
        inactive: 'Pendaftaran nonaktif',
    }[status] || 'Pendaftaran belum tersedia';
}

function registrationWindowClass(status) {
    return {
        upcoming: 'bg-info-container text-on-info-container',
        open: 'bg-success-container text-on-success-container',
        closed: 'bg-warning-container text-on-warning-container',
        inactive: 'bg-neutral-container text-on-neutral-container',
    }[status] || 'bg-neutral-container text-on-neutral-container';
}

function canRegister(slotUjian) {
    return slotStatus(slotUjian) === 'upcoming'
        && slotUjian.pendaftaran_terbuka === true
        && !slotPenuh(slotUjian)
        && ['pending', 'approved'].includes(slotUjian.pendaftaran_status) === false;
}

function slotTerisi(slotUjian) {
    return Number(slotUjian.pendaftaran_disetujui_count || 0)
        + Number(slotUjian.pendaftaran_pending_count || 0);
}

function slotPenuh(slotUjian) {
    return Number(slotUjian.kapasitas_peserta || 0) > 0
        && slotTerisi(slotUjian) >= Number(slotUjian.kapasitas_peserta);
}

function adaPendaftaranAktifDiUjian(periode) {
    return props.ujianDenganPendaftaranAktif.includes(periode.ujian?.id);
}

function canCancel(slotUjian) {
    return ['pending', 'approved'].includes(slotUjian.pendaftaran_status)
        && (slotUjian.pendaftaran_status === 'pending' || slotStatus(slotUjian) === 'upcoming');
}

function openRegistration(slotUjian) {
    selectedSlot.value = slotUjian;
    showRegistrationModal.value = true;
}

function closeRegistration() {
    showRegistrationModal.value = false;
}

async function cancelRegistration(slotUjian) {
    if (!await confirm.confirm('Batalkan pendaftaran pada slot ini?')) return;

    const registration = props.periodeUjian
        .flatMap(period => period.slot_ujian || [])
        .find(slot => slot.id === slotUjian.id);

    if (!registration?.pendaftaran_status) return;

    router.delete(route('ujian.pendaftaran.batalkan', registration.pendaftaran_id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Jadwal Ujian" />
    <TataLetakDasbor
        title="Jadwal Ujian"
        subtitle="Pilih konteks ujian untuk melihat slot yang tersedia"
        :back-href="pageBackUrl"
    >
        <ContextSummaryTable
            v-if="!context.program_tes_id"
            table-key="ujian-jadwal-program-tes"
            title="Daftar Program Tes"
            :data="ringkasanProgramTes"
            :columns="programTesColumns"
            search-placeholder="Cari program tes..."
            @select="selectProgramTes"
        />

        <ContextSummaryTable
            v-else-if="!context.ujian_id"
            table-key="ujian-jadwal-ujian"
            title="Daftar Ujian"
            :data="ringkasanUjian"
            :columns="ujianColumns"
            search-placeholder="Cari ujian..."
            @select="selectUjian"
        />

        <ContextSummaryTable
            v-else-if="!context.periode_ujian_id"
            table-key="ujian-jadwal-periode"
            title="Daftar Periode Ujian"
            :data="ringkasanPeriode"
            :columns="periodeColumns"
            search-placeholder="Cari periode..."
            @select="selectPeriode"
        />

        <template v-else-if="periodeUjian.length > 0">
            <BaseCard v-for="periode in periodeUjian" :key="periode.id">
                <div class="mb-4 flex flex-col justify-between gap-4 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-title-lg font-bold text-text-heading">{{ periode.judul }}</h2>
                        <p class="mt-1 text-body-md text-text-muted">
                            {{ periode.ujian?.judul || '-' }}
                            <span v-if="periode.ujian?.pelaksanaan === 'offline'">· Offline</span>
                        </p>
                    </div>
                    <div class="flex items-center gap-2 text-label-md text-text-muted">
                        <IconCalendarEvent :size="16" />
                        <span>{{ formatDate(periode.tanggal_mulai) }} - {{ formatDate(periode.tanggal_selesai) }}</span>
                    </div>
                </div>
                <span class="mb-4 inline-flex rounded-full px-3 py-1 text-label-md font-medium" :class="registrationWindowClass(periode.status_pendaftaran)">
                    {{ registrationWindowLabel(periode.status_pendaftaran) }}
                </span>

                <div v-if="periode.slot_ujian?.length" class="divide-y divide-outline-variant/20">
                    <div
                        v-for="slotUjian in periode.slot_ujian"
                        :key="slotUjian.id"
                        class="flex flex-col justify-between gap-4 py-4 md:flex-row md:items-center"
                    >
                        <div class="flex items-center gap-4">
                            <BaseIconBadge :size="48">
                                <IconClock :size="20" />
                            </BaseIconBadge>
                            <div>
                                <p class="font-medium text-text-heading">
                                    {{ formatHari(slotUjian.tanggal) }}
                                </p>
                                <p class="text-label-md text-text-muted">
                                    {{ formatTime(slotUjian.waktu_mulai) }} - {{ formatTime(slotUjian.waktu_selesai) }} WIB
                                    · Toleransi {{ slotUjian.toleransi_keterlambatan_menit }} menit
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 md:justify-end">
                            <div class="flex items-center gap-1.5 text-label-md text-text-muted">
                                <IconUsers :size="14" />
                                <span>{{ slotTerisi(slotUjian) }}/{{ slotUjian.kapasitas_peserta }}</span>
                            </div>
                            <span
                                class="rounded-full px-3 py-1 text-label-md font-medium"
                                :class="{
                                    'bg-success-container text-on-success-container': slotStatus(slotUjian) === 'active',
                                    'bg-neutral-container text-on-neutral-container': slotStatus(slotUjian) === 'past',
                                    'bg-info-container text-on-info-container': slotStatus(slotUjian) === 'upcoming',
                                }"
                            >
                                {{ slotPenuh(slotUjian) && slotStatus(slotUjian) === 'upcoming' ? 'Kuota Penuh' : slotStatusLabel(slotUjian) }}
                            </span>
                            <span
                                v-if="slotUjian.pendaftaran_status"
                                class="rounded-full px-3 py-1 text-label-md font-medium"
                                :class="registrationClass(slotUjian.pendaftaran_status)"
                            >
                                {{ registrationLabel(slotUjian.pendaftaran_status) }}
                            </span>
                            <BaseButton
                                v-if="bisaLanjutkanSlot(slotUjian)"
                                :href="route('ujian.kerjakan', slotUjian.sesi_aktif_id)"
                                size="sm"
                            >
                                <IconClipboardCheck :size="16" /> Lanjutkan Ujian
                            </BaseButton>
                            <BaseButton
                                v-else-if="sesiSudahSelesaiSlot(slotUjian)"
                                type="button"
                                size="sm"
                                disabled
                            >
                                {{ labelSesi(slotUjian) }}
                            </BaseButton>
                            <BaseButton
                                v-else-if="sesiLainBerjalanSlot(slotUjian)"
                                type="button"
                                size="sm"
                                disabled
                            >
                                Sesi Lain Sedang Berjalan
                            </BaseButton>
                            <BaseButton
                                v-else-if="canRegister(slotUjian) && !adaPendaftaranAktifDiUjian(periode)"
                                type="button"
                                size="sm"
                                @click="openRegistration(slotUjian)"
                            >
                                Daftar Ujian
                            </BaseButton>
                            <BaseButton
                                v-else-if="periode.ujian?.pelaksanaan === 'offline' && slotUjian.pendaftaran_status === 'approved'"
                                type="button"
                                size="sm"
                                disabled
                            >
                                <IconClock :size="16" />
                                {{ slotStatus(slotUjian) === 'past' ? 'Jadwal Selesai' : 'Hadir sesuai jadwal' }}
                            </BaseButton>
                            <BaseButton
                                v-else-if="bisaMulaiSlot(slotUjian)"
                                :href="route('ujian.pemeriksaan-awal', slotUjian.id)"
                                size="sm"
                            >
                                <IconClipboardCheck :size="16" /> Mulai Ujian
                            </BaseButton>
                            <BaseButton
                                v-else-if="slotUjian.pendaftaran_status === 'approved' && slotStatus(slotUjian) !== 'past'"
                                type="button"
                                size="sm"
                                disabled
                            >
                                {{ slotStatus(slotUjian) === 'active' ? 'Waktu Masuk Berakhir' : 'Belum Waktunya' }}
                            </BaseButton>
                            <BaseButton
                                v-if="canCancel(slotUjian)"
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="cancelRegistration(slotUjian)"
                            >
                                Batalkan
                            </BaseButton>
                        </div>
                    </div>
                </div>
                <div v-else class="py-4 text-center text-body-md text-text-muted">
                    Belum ada slot ujian tersedia untuk jadwal ini.
                </div>
            </BaseCard>
        </template>

        <div v-else class="rounded-2xl border border-outline-variant/30 bg-surface-white px-6 py-12 text-center shadow-soft">
            <IconCalendarEvent class="mx-auto mb-4 text-text-muted" :size="48" stroke="1.5" />
            <p class="text-body-md text-text-muted">Belum ada jadwal ujian yang tersedia.</p>
        </div>

        <PendaftaranUjianModal
            :show="showRegistrationModal"
            :slot-ujian="selectedSlot"
            :profil="props.profil"
            :profil-lengkap="props.profilLengkap"
            @close="closeRegistration"
            @saved="closeRegistration"
        />
    </TataLetakDasbor>
</template>
