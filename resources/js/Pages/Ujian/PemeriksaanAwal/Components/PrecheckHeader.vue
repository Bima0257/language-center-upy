<script setup>
import { IconAlertTriangle } from '@tabler/icons-vue';

defineProps({
    slotUjian: { type: Object, required: true },
    lateDeadline: { type: String, required: true },
});
</script>

<template>
    <div>
        <h1 class="mb-1 text-title-lg font-semibold text-text-heading">{{ slotUjian.periode_ujian?.ujian?.judul }}</h1>
        <p class="text-label-md text-text-muted">
            {{ slotUjian.periode_ujian?.judul }} — Jadwal {{ slotUjian.waktu_mulai?.substring(0, 5) }}–{{ slotUjian.waktu_selesai?.substring(0, 5) }} WIB
        </p>
        <p class="mt-1 flex items-start gap-1.5 text-xs text-warning">
            <IconAlertTriangle :size="14" class="mt-px shrink-0" />
            <span>Mulai ujian harus dilakukan sebelum pukul {{ lateDeadline }} WIB (toleransi {{ slotUjian.toleransi_keterlambatan_menit ?? 15 }} menit).</span>
        </p>
    </div>
</template>
