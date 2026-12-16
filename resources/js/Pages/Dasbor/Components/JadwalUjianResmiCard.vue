<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconCalendarEvent, IconUsers } from '@tabler/icons-vue';
import BaseCompactCard from '@/Components/Base/BaseCompactCard.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import { formatTanggalWib } from '@/utils/tanggal';
import {
    slotPenuh,
    slotStatus,
    slotTerisi,
    statusPendaftaranSlot,
} from '@/constants/statusSlotUjian';

const props = defineProps({
    jadwal: { type: Array, default: () => [] },
});

const jadwalTampil = computed(() => props.jadwal.slice(0, 3));

const ujianDenganPendaftaranAktif = computed(() => new Set(
    props.jadwal
        .filter((slot) => ['pending', 'approved'].includes(slot.pendaftaran_status))
        .map((slot) => slot.ujian_id),
));

function adaPendaftaranAktif(slot) {
    return ujianDenganPendaftaranAktif.value.has(slot.ujian_id);
}

function status(slot) {
    return statusPendaftaranSlot(slot, adaPendaftaranAktif(slot));
}

function bisaDaftar(slot) {
    return slot.pendaftaran_terbuka === true
        && slotStatus(slot) === 'upcoming'
        && !adaPendaftaranAktif(slot)
        && !slotPenuh(slot)
        && !['pending', 'approved'].includes(slot.pendaftaran_status);
}

function formatDate(value) {
    return formatTanggalWib(value, { month: 'short' });
}

function formatTime(value) {
    return value ? value.substring(0, 5) : '-';
}
</script>

<template>
    <div>
        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
            <h3 class="min-w-0 text-base font-bold leading-snug text-text-heading sm:text-title-lg">Jadwal Ujian Resmi</h3>
            <Link
                :href="route('ujian.pendaftaran.daftar')"
                class="shrink-0 text-label-md font-semibold text-primary hover:underline"
            >
                Lihat Semua
            </Link>
        </div>

        <div v-if="jadwal.length" class="space-y-2">
            <BaseCompactCard
                v-for="slot in jadwalTampil"
                :key="slot.id"
                :icon="IconCalendarEvent"
                :title="slot.ujian || '-'"
                :subtitle="`${slot.periode || '-'} · ${slot.program_tes || '-'}`"
                :status-label="status(slot).label"
                :status-variant="status(slot).variant"
                :meta-items="[
                    {
                        icon: IconCalendarEvent,
                        label: `${formatDate(slot.tanggal)} · ${formatTime(slot.waktu_mulai)}–${formatTime(slot.waktu_selesai)} WIB`,
                    },
                    { icon: IconUsers, label: `Kuota ${slotTerisi(slot)}/${slot.kapasitas_peserta}` },
                ]"
                :href="route('ujian.pendaftaran.daftar', { slot_ujian_id: slot.id })"
                :elevated="false"
            >
                <template v-if="bisaDaftar(slot)" #actions>
                    <BaseButton
                        :href="route('ujian.pendaftaran.daftar', { slot_ujian_id: slot.id })"
                        size="sm"
                        class="w-full justify-center sm:w-auto"
                    >
                        Daftar Ujian
                    </BaseButton>
                </template>
            </BaseCompactCard>
        </div>

        <div
            v-else
            class="rounded-2xl border border-dashed border-outline-variant/60 bg-surface-white p-4 text-center"
        >
            <IconCalendarEvent class="mx-auto mb-2 text-text-muted" :size="28" stroke="1.5" />
            <p class="text-body-md text-text-muted">Belum ada jadwal ujian resmi.</p>
            <Link
                :href="route('ujian.pendaftaran.daftar')"
                class="mt-2 inline-block text-label-md font-semibold text-primary hover:underline"
            >
                Lihat jadwal ujian
            </Link>
        </div>
    </div>
</template>
