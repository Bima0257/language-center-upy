<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import { statusPendaftaranLabel, statusPendaftaranVariant } from '@/constants/statusPendaftaran';
import {
    bisaDaftarSlot,
    bisaLanjutkanSlot,
    bisaMulaiSlot,
    sesiLainBerjalanSlot,
    sesiSudahSelesaiSlot,
    slotStatus,
    slotStatusLabel,
    slotStatusVariant,
    statusSesiSlot,
} from '@/constants/statusSlotUjian';
import { IconClipboardCheck, IconClock } from '@tabler/icons-vue';

const props = defineProps({
    slotUjian: { type: Object, required: true },
    adaPendaftaranAktifPeriode: { type: Boolean, default: false },
    offline: { type: Boolean, default: false },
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

function labelSesi(slotUjian) {
    if (statusSesiSlot(slotUjian) === 'terminated') {
        return 'Ujian Dihentikan';
    }

    return 'Selesai';
}

function labelOffline(slotUjian) {
    return slotStatus(slotUjian) === 'past' ? 'Jadwal Selesai' : 'Hadir sesuai jadwal';
}

const kelasTombol = 'w-full min-h-11 md:min-h-0 md:w-auto';
</script>

<template>
    <div class="flex w-full flex-wrap items-center gap-2 md:w-auto md:justify-end">
        <BaseBadge v-if="offline" variant="pastel-peach" wrap>
            Offline
        </BaseBadge>
        <template v-if="!sudahDisetujui(slotUjian)">
            <BaseBadge :variant="slotStatusVariant(slotUjian)" wrap>
                {{ slotStatusLabel(slotUjian) }}
            </BaseBadge>
            <BaseBadge
                v-if="slotUjian.pendaftaran_status"
                :variant="statusPendaftaranVariant(slotUjian.pendaftaran_status)"
                wrap
            >
                {{ statusPendaftaranLabel(slotUjian.pendaftaran_status) }}
            </BaseBadge>
        </template>

        <BaseButton
            v-if="bisaLanjutkanSlot(slotUjian)"
            :href="route('ujian.kerjakan', slotUjian.sesi_aktif_id)"
            size="sm"
            :class="kelasTombol"
        >
            <IconClipboardCheck :size="16" />
            Lanjutkan Ujian
        </BaseButton>
        <BaseButton
            v-else-if="sesiSudahSelesaiSlot(slotUjian)"
            type="button"
            size="sm"
            disabled
            :class="kelasTombol"
        >
            <IconClock :size="16" />
            {{ labelSesi(slotUjian) }}
        </BaseButton>
        <BaseButton
            v-else-if="sesiLainBerjalanSlot(slotUjian)"
            type="button"
            size="sm"
            disabled
            :class="kelasTombol"
        >
            <IconClock :size="16" />
            Sesi Lain Sedang Berjalan
        </BaseButton>
        <BaseButton
            v-else-if="offline && sudahDisetujui(slotUjian)"
            type="button"
            size="sm"
            disabled
            :class="kelasTombol"
        >
            <IconClock :size="16" />
            {{ labelOffline(slotUjian) }}
        </BaseButton>
        <BaseButton
            v-else-if="sudahDisetujui(slotUjian) && bisaMulaiSlot(slotUjian)"
            :href="route('ujian.pemeriksaan-awal', slotUjian.id)"
            size="sm"
            :class="kelasTombol"
        >
            <IconClipboardCheck :size="16" />
            Mulai Ujian
        </BaseButton>
        <BaseButton
            v-else-if="sudahDisetujui(slotUjian)"
            type="button"
            size="sm"
            disabled
            :class="kelasTombol"
        >
            <IconClock :size="16" />
            {{ labelTombolMulai(slotUjian) }}
        </BaseButton>
        <BaseButton
            v-else-if="bisaMendaftar(slotUjian)"
            :href="route('ujian.pendaftaran.daftar', { slot_ujian_id: slotUjian.id })"
            size="sm"
            :class="kelasTombol"
        >
            Daftar Ujian
        </BaseButton>
    </div>
</template>
