<script setup>
import AksiSesiUjian from '@/Pages/Ujian/Resmi/Components/AksiSesiUjian.vue';
import { formatHari, formatJam } from '@/Pages/Ujian/Resmi/format';
import { IconCalendarEvent, IconClock, IconUsers } from '@tabler/icons-vue';

defineProps({
    slotUjian: { type: Object, required: true },
    adaPendaftaranAktifPeriode: { type: Boolean, default: false },
    offline: { type: Boolean, default: false },
});
</script>

<template>
    <div class="px-4 py-4 transition-colors hover:bg-surface-container-low/40 md:py-3">
        <div
            class="grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,1.4fr)_8rem_9rem_auto] xl:items-center"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                    Jadwal Ujian
                </p>
                <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-label-md font-medium leading-snug text-text-heading">
                    <IconCalendarEvent :size="14" class="shrink-0 text-text-muted" />
                    <span class="min-w-0">{{ formatHari(slotUjian.tanggal) }}</span>
                </p>
            </div>

            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                    Waktu
                </p>
                <p class="mt-0.5 flex items-center gap-1.5 whitespace-nowrap text-label-md tabular-nums text-text-body">
                    <IconClock :size="14" class="shrink-0 text-text-muted" />
                    {{ formatJam(slotUjian.waktu_mulai) }}&ndash;{{ formatJam(slotUjian.waktu_selesai) }} WIB
                </p>
            </div>

            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                    Kuota
                </p>
                <p class="mt-0.5 flex items-center gap-1.5 whitespace-nowrap text-label-md tabular-nums text-text-body">
                    <IconUsers :size="14" class="shrink-0 text-text-muted" />
                    {{ slotUjian.pendaftaran_disetujui_count || 0 }}/{{ slotUjian.kapasitas_peserta || '-' }} peserta
                </p>
            </div>

            <div class="w-full md:w-auto md:justify-self-end">
                <AksiSesiUjian
                    :slot-ujian="slotUjian"
                    :ada-pendaftaran-aktif-periode="adaPendaftaranAktifPeriode"
                    :offline="offline"
                />
            </div>
        </div>
    </div>
</template>
