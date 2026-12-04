<script setup>
import { IconCamera, IconCheck, IconLoader2, IconX } from '@tabler/icons-vue';

defineProps({
    cameraOk: { type: Boolean, default: false },
    cameraChecking: { type: Boolean, default: false },
    cameraError: { type: String, default: '' },
    photoPreview: { type: String, default: null },
});
</script>

<template>
    <div class="flex h-full flex-col gap-2 rounded-xl bg-surface-container-low p-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <IconCamera class="shrink-0 text-text-muted" :size="18" stroke="1.5" />
                <p class="text-label-md font-medium text-text-heading">Kamera</p>
            </div>

            <IconCheck v-if="photoPreview" class="shrink-0 text-success" :size="18" />
            <IconX v-else-if="cameraError" class="shrink-0 text-error-red" :size="18" />
            <IconLoader2 v-else-if="cameraChecking" class="shrink-0 animate-spin text-text-muted" :size="18" />
        </div>

        <p class="text-xs text-text-muted">
            <template v-if="cameraError">Kamera bermasalah</template>
            <template v-else-if="cameraChecking">Memeriksa kamera...</template>
            <template v-else-if="photoPreview">Foto berhasil diambil</template>
            <template v-else-if="cameraOk">Kamera aktif — ambil foto</template>
            <template v-else>Belum dicek</template>
        </p>
    </div>
</template>
