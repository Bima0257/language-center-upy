<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import { statusPendaftaranLabel, statusPendaftaranVariant } from '@/constants/statusPendaftaran';
import {
    bisaDaftarSlot,
    bisaLanjutkanSlot,
    bisaMulaiSlot,
    slotStatus,
    slotStatusLabel,
    slotStatusVariant,
} from '@/constants/statusSlotUjian';
import { IconClipboardCheck, IconClock } from '@tabler/icons-vue';

const props = defineProps({
    slotUjian: { type: Object, required: true },
    adaPendaftaranAktifPeriode: { type: Boolean, default: false },
});

function sudahDisetujui(slotUjian) {
    return slotUjian.pendaftaran_status === 'approved';
}

function labelTombolMulai(slotUjian) {
    if (slotStatus(slotUjian) === 'past') {
        return 'Jadwal Selesai';
    }

    if (slotStatus(slotUjian) === 'active') {
        return 'Waktu Masuk Berakhir';
    }

    return 'Belum Waktunya';
}

function bisaMendaftar(slotUjian) {
    return bisaDaftarSlot(slotUjian) && !props.adaPendaftaranAktifPeriode;
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-end gap-2">
        <template v-if="!sudahDisetujui(slotUjian)">
            <BaseBadge :variant="slotStatusVariant(slotUjian)">
                {{ slotStatusLabel(slotUjian) }}
            </BaseBadge>
            <BaseBadge
                v-if="slotUjian.pendaftaran_status"
                :variant="statusPendaftaranVariant(slotUjian.pendaftaran_status)"
            >
                {{ statusPendaftaranLabel(slotUjian.pendaftaran_status) }}
            </BaseBadge>
        </template>

        <BaseButton
            v-if="bisaLanjutkanSlot(slotUjian)"
            :href="route('ujian.kerjakan', slotUjian.sesi_aktif_id)"
            size="sm"
        >
            <IconClipboardCheck :size="16" />
            Lanjutkan Ujian
        </BaseButton>
        <BaseButton
            v-else-if="sudahDisetujui(slotUjian) && bisaMulaiSlot(slotUjian)"
            :href="route('ujian.pemeriksaan-awal', slotUjian.id)"
            size="sm"
        >
            <IconClipboardCheck :size="16" />
            Mulai Ujian
        </BaseButton>
        <BaseButton
            v-else-if="sudahDisetujui(slotUjian)"
            type="button"
            size="sm"
            disabled
        >
            <IconClock :size="16" />
            {{ labelTombolMulai(slotUjian) }}
        </BaseButton>
        <BaseButton
            v-else-if="bisaMendaftar(slotUjian)"
            :href="route('ujian.pendaftaran.daftar', { slot_ujian_id: slotUjian.id })"
            size="sm"
        >
            Daftar Ujian
        </BaseButton>
    </div>
</template>
