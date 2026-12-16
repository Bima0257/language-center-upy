<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import PendaftaranUjianModal from '@/Components/Ujian/PendaftaranUjianModal.vue';
import Pagination from '@/Components/Shared/Pagination.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { formatTanggalWib } from '@/utils/tanggal';
import { statusPendaftaranLabel, statusPendaftaranVariant } from '@/constants/statusPendaftaran';
import {
    slotPenuh,
    slotStatus,
    slotTerisi,
    statusPendaftaranSlot,
} from '@/constants/statusSlotUjian';
import {
    IconBan,
    IconCalendarEvent,
    IconCircleCheck,
    IconClock,
    IconFileDescription,
    IconHistory,
    IconUsers,
    IconX,
} from '@tabler/icons-vue';

const props = defineProps({
    periodeUjian: { type: Array, default: () => [] },
    pendaftaranSaya: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0, per_page: 15 }),
    },
    filters: { type: Object, default: () => ({}) },
    profil: { type: Object, default: null },
    profilLengkap: { type: Boolean, default: false },
    fakultas: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
    prodiTerkunci: { type: Boolean, default: false },
});

const confirm = useConfirm();
const showRegistrationModal = ref(false);
const selectedSlot = ref(null);

function formatDate(date) {
    return formatTanggalWib(date, { month: 'short' });
}

function formatTime(time) {
    if (!time) return '-';

    return time.substring(0, 5);
}

function isActiveRegistration(status) {
    return ['pending', 'approved'].includes(status);
}

function canRegister(slotUjian, adaPendaftaranAktifUjian = false) {
    return slotUjian.pendaftaran_terbuka === true
        && slotStatus(slotUjian) === 'upcoming'
        && !adaPendaftaranAktifUjian
        && !slotPenuh(slotUjian)
        && !isActiveRegistration(slotUjian.pendaftaran_status);
}

function canCancelPendaftaran(pendaftaran) {
    if (!isActiveRegistration(pendaftaran.status) || pendaftaran.slot_ujian === null) {
        return false;
    }

    return pendaftaran.status === 'pending' || slotStatus(pendaftaran.slot_ujian) === 'upcoming';
}

function statusIconFor(status) {
    return {
        pending: IconClock,
        approved: IconCircleCheck,
        rejected: IconX,
        cancelled: IconBan,
    }[status] || null;
}

function descriptionToneFor(status) {
    return {
        pending: 'warning',
        approved: 'success',
        rejected: 'danger',
        cancelled: 'muted',
    }[status] || 'muted';
}

function openRegistration(slotUjian) {
    selectedSlot.value = slotUjian;
    showRegistrationModal.value = true;
}

function closeRegistration() {
    showRegistrationModal.value = false;
}

async function cancelPendaftaran(pendaftaran) {
    if (!await confirm.confirm('Batalkan pendaftaran pada jadwal ini?')) return;

    router.delete(route('ujian.pendaftaran.batalkan', pendaftaran.id), {
        preserveScroll: true,
    });
}

const ujianDenganPendaftaranAktif = computed(() => new Set(
    props.periodeUjian
        .filter(periode => (periode.slot_ujian || [])
            .some(slotUjian => isActiveRegistration(slotUjian.pendaftaran_status)))
        .map(periode => periode.ujian?.id),
));

const slotTersedia = computed(() =>
    props.periodeUjian.flatMap((periode) => {
        const adaPendaftaranAktifUjian = ujianDenganPendaftaranAktif.value.has(periode.ujian?.id);

        return (periode.slot_ujian || [])
            .filter(slotUjian => canRegister(slotUjian, adaPendaftaranAktifUjian))
            .map(slotUjian => ({ periode, slotUjian }));
    }),
);

const slotSemua = computed(() =>
    props.periodeUjian.flatMap((periode) => {
        const adaPendaftaranAktifUjian = ujianDenganPendaftaranAktif.value.has(periode.ujian?.id);

        return (periode.slot_ujian || []).map((slotUjian) => ({
            periode,
            slotUjian,
            adaPendaftaranAktifUjian,
            status: statusPendaftaranSlot(slotUjian, adaPendaftaranAktifUjian),
        }));
    }),
);

const jumlahSlotTersedia = computed(() => slotTersedia.value.length);
const riwayatPendaftaran = computed(() => props.pendaftaranSaya?.data ?? []);
const jumlahRiwayatPendaftaran = computed(() => props.pendaftaranSaya?.total ?? 0);

onMounted(() => {
    const slotUjianId = props.filters?.slot_ujian_id;

    if (!slotUjianId) return;

    const slotTerpilih = slotTersedia.value.find(
        ({ slotUjian }) => slotUjian.id === slotUjianId,
    );

    if (slotTerpilih) {
        openRegistration(slotTerpilih.slotUjian);
    }
});

const tabs = computed(() => [
    {
        value: 'dibuka',
        label: `Jadwal Ujian (${slotSemua.value.length})`,
        mobileLabel: `Jadwal (${slotSemua.value.length})`,
    },
    {
        value: 'riwayat',
        label: `Riwayat Pendaftaran (${jumlahRiwayatPendaftaran.value})`,
        mobileLabel: `Riwayat (${jumlahRiwayatPendaftaran.value})`,
    },
]);

const activeTab = ref(
    props.filters?.tab === 'riwayat'
        || (slotSemua.value.length === 0 && jumlahRiwayatPendaftaran.value > 0)
        ? 'riwayat'
        : 'dibuka',
);
</script>

<template>
    <Head title="Pendaftaran Ujian Resmi" />
    <TataLetakDasbor
        title="Pendaftaran Ujian Resmi"
        subtitle="Informasi pendaftaran dan proses daftar ujian resmi"
    >
        <div class="relative">
            <BaseTabsChrome
                v-model="activeTab"
                :items="tabs"
                aria-label="Pendaftaran ujian"
                class="relative z-10 -mb-px px-3 sm:px-5"
            />

            <BaseCard padding="p-0" class="border-t-0! overflow-hidden">
                <div v-if="activeTab === 'dibuka'" class="p-4">
                    <p v-if="slotSemua.length > 0" class="mb-3 text-label-md text-text-muted">
                        {{ jumlahSlotTersedia }} dari {{ slotSemua.length }} jadwal dapat didaftarkan.
                    </p>

                    <div v-if="slotSemua.length > 0" class="space-y-3">
                        <BaseCompactCard
                            v-for="{ periode, slotUjian, adaPendaftaranAktifUjian, status } in slotSemua"
                            :key="`slot-${slotUjian.id}`"
                            :icon="IconCalendarEvent"
                            :title="periode.ujian?.judul || '-'"
                            :subtitle="`${periode.judul} · ${periode.ujian?.program_tes?.nama || '-'}`"
                            :status-label="status.label"
                            :status-variant="status.variant"
                            :meta-items="[
                                { icon: IconCalendarEvent, label: `${formatDate(slotUjian.tanggal)} · ${formatTime(slotUjian.waktu_mulai)}–${formatTime(slotUjian.waktu_selesai)} WIB` },
                                { icon: IconUsers, label: `Kuota ${slotTerisi(slotUjian)}/${slotUjian.kapasitas_peserta}` },
                            ]"
                            :elevated="false"
                        >
                            <template v-if="canRegister(slotUjian, adaPendaftaranAktifUjian)" #actions>
                                <BaseButton size="sm" class="min-h-11 w-full sm:min-h-0 sm:w-auto" @click="openRegistration(slotUjian)">
                                    Daftar Ujian
                                </BaseButton>
                            </template>
                        </BaseCompactCard>
                    </div>

                    <div v-else class="px-4 py-6 text-center sm:py-8">
                        <IconCalendarEvent class="mx-auto mb-3 text-text-muted" :size="32" stroke="1.5" />
                        <p class="break-words text-body-md text-text-muted">Belum ada jadwal ujian resmi.</p>
                    </div>
                </div>

                <div v-else class="p-4">
                    <div v-if="riwayatPendaftaran.length > 0" class="space-y-3">
                        <BaseCompactCard
                            v-for="pendaftaran in riwayatPendaftaran"
                            :key="`riwayat-${pendaftaran.id}`"
                            :icon="IconFileDescription"
                            :title="pendaftaran.slot_ujian?.periode_ujian?.ujian?.judul || '-'"
                            :subtitle="`${pendaftaran.slot_ujian?.periode_ujian?.judul || '-'} · ${pendaftaran.slot_ujian?.periode_ujian?.ujian?.program_tes?.nama || '-'}`"
                            :status-label="statusPendaftaranLabel(pendaftaran.status)"
                            :status-variant="statusPendaftaranVariant(pendaftaran.status)"
                            :status-icon="statusIconFor(pendaftaran.status)"
                            :meta-items="[
                                { icon: IconCalendarEvent, label: `${formatDate(pendaftaran.slot_ujian?.tanggal)} · ${formatTime(pendaftaran.slot_ujian?.waktu_mulai)}–${formatTime(pendaftaran.slot_ujian?.waktu_selesai)} WIB` },
                            ]"
                            :description="pendaftaran.catatan_admin || ''"
                            :description-tone="descriptionToneFor(pendaftaran.status)"
                            :elevated="false"
                        >
                            <template v-if="pendaftaran.catatan_admin" #description>
                                <RichTextViewer
                                    :content="pendaftaran.catatan_admin"
                                    variant="muted"
                                    class="mt-1 text-label-md"
                                />
                            </template>

                            <template v-if="canCancelPendaftaran(pendaftaran)" #actions>
                                <BaseButton
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    class="min-h-11 w-full sm:min-h-0 sm:w-auto"
                                    @click="cancelPendaftaran(pendaftaran)"
                                >
                                    Batalkan
                                </BaseButton>
                            </template>
                        </BaseCompactCard>

                        <Pagination
                            :links="props.pendaftaranSaya.links"
                            :total="props.pendaftaranSaya.total"
                            :per-page="props.pendaftaranSaya.per_page"
                        />
                    </div>

                    <div v-else class="px-4 py-6 text-center sm:py-8">
                        <IconHistory class="mx-auto mb-3 text-text-muted" :size="32" stroke="1.5" />
                        <p class="break-words text-body-md text-text-muted">Belum ada riwayat pendaftaran.</p>
                    </div>
                </div>
            </BaseCard>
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
