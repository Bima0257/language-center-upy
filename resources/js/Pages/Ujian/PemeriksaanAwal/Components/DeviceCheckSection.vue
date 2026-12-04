<script setup>
import { IconCheck, IconDeviceDesktop, IconX } from '@tabler/icons-vue';

defineProps({
    deviceType: { type: String, default: null },
    deviceOk: { type: Boolean, default: false },
});
</script>

<template>
    <div class="flex h-full flex-col gap-2 rounded-xl bg-surface-container-low p-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <IconDeviceDesktop class="shrink-0 text-text-muted" :size="18" stroke="1.5" />
                <p class="text-label-md font-medium text-text-heading">Perangkat</p>
            </div>

            <IconCheck v-if="deviceOk" class="shrink-0 text-success" :size="18" />
            <IconX v-else-if="deviceType" class="shrink-0 text-error-red" :size="18" />
        </div>

        <p class="text-xs text-text-muted">
            <template v-if="deviceType === 'desktop'">Laptop / Komputer — Terdeteksi</template>
            <template v-else-if="deviceType === 'mobile'">HP — Tidak diperbolehkan</template>
            <template v-else-if="deviceType === 'tablet'">Tablet — Tidak diperbolehkan</template>
            <template v-else>Memeriksa...</template>
        </p>

        <p v-if="deviceType && !deviceOk" class="text-xs text-error-red">
            Ujian hanya dapat diakses dari laptop atau komputer.
        </p>
    </div>
</template>
