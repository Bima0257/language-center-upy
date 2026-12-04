<script setup>
import { IconCheck, IconLoader2, IconWifi, IconX } from '@tabler/icons-vue';

defineProps({
    status: { type: String, default: 'memeriksa' },
});

defineEmits(['retry']);
</script>

<template>
    <div class="flex h-full flex-col gap-2 rounded-xl bg-surface-container-low p-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <IconWifi class="shrink-0 text-text-muted" :size="18" stroke="1.5" />
                <p class="text-label-md font-medium text-text-heading">Koneksi Internet</p>
            </div>

            <IconCheck v-if="status === 'stabil'" class="shrink-0 text-success" :size="18" />
            <IconX v-else-if="status === 'bermasalah'" class="shrink-0 text-error-red" :size="18" />
            <IconLoader2 v-else class="shrink-0 animate-spin text-text-muted" :size="18" />
        </div>

        <p class="text-xs text-text-muted">
            <template v-if="status === 'stabil'">Stabil</template>
            <template v-else-if="status === 'bermasalah'">Bermasalah</template>
            <template v-else>Memeriksa koneksi...</template>
        </p>

        <button
            v-if="status === 'bermasalah'"
            type="button"
            class="mt-auto self-start text-xs font-semibold text-secondary hover:underline"
            @click="$emit('retry')"
        >
            Coba lagi
        </button>
    </div>
</template>
