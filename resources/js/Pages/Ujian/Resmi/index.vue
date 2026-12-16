<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import EmptyState from '@/Components/Shared/EmptyState.vue';
import KartuUjianResmi from '@/Pages/Ujian/Resmi/Components/KartuUjianResmi.vue';
import { slotRelevanUntukPeserta } from '@/constants/statusSlotUjian';
import { IconCalendarEvent } from '@tabler/icons-vue';

const props = defineProps({
    periodeUjian: { type: Array, default: () => [] },
    ujianDenganPendaftaranAktif: { type: Array, default: () => [] },
});

const daftarUjian = computed(() => {
    const grup = new Map();

    for (const periode of props.periodeUjian) {
        const slotRelevan = (periode.slot_ujian || []).filter(slotRelevanUntukPeserta);

        if (slotRelevan.length === 0 || !periode.ujian) {
            continue;
        }

        if (!grup.has(periode.ujian.id)) {
            grup.set(periode.ujian.id, { ujian: periode.ujian, periode: [] });
        }

        grup.get(periode.ujian.id).periode.push({ ...periode, slot_ujian: slotRelevan });
    }

    return [...grup.values()];
});
</script>

<template>
    <Head title="Ujian Resmi" />
    <TataLetakDasbor title="Ujian Resmi" subtitle="Daftar ujian resmi yang tersedia untuk Anda">
        <EmptyState
            v-if="daftarUjian.length === 0"
            :icon="IconCalendarEvent"
            title="Belum Ada Ujian Resmi"
            description="Saat ini belum ada ujian resmi yang berjadwal untuk Anda."
        />

        <div v-else class="space-y-4 sm:space-y-5">
            <KartuUjianResmi
                v-for="grup in daftarUjian"
                :key="grup.ujian.id"
                :ujian="grup.ujian"
                :periode="grup.periode"
                :ada-pendaftaran-aktif-ujian="ujianDenganPendaftaranAktif.includes(grup.ujian.id)"
            />
        </div>
    </TataLetakDasbor>
</template>
