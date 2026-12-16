<script setup>
import { IconInfoCircle } from '@tabler/icons-vue';

defineProps({
    answered: { type: Number, default: 0 },
    total: { type: Number, default: 0 },
    showPetunjuk: { type: Boolean, default: false },
    isOffline: { type: Boolean, default: false },
    saveError: { type: Boolean, default: false },
});

defineEmits(['show-petunjuk', 'retry-save']);
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-2 border-b border-outline-variant/40 px-3 py-2 text-xs text-text-muted sm:px-4"
    >
        <span class="font-semibold text-text-heading">
            Terjawab {{ answered }}/{{ total }}
        </span>
        <div class="ml-auto flex items-center gap-2">
            <button
                v-if="showPetunjuk"
                type="button"
                class="inline-flex items-center gap-1 rounded-full border border-outline-variant/70 bg-surface-white px-2.5 py-1 text-[11px] font-semibold text-primary transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40"
                @click="$emit('show-petunjuk')"
            >
                <IconInfoCircle :size="13" />
                Petunjuk
            </button>
            <span
                v-if="isOffline"
                class="rounded-full bg-warning-container px-2.5 py-1 text-[11px] font-semibold text-on-warning-container"
                title="Jawaban disimpan sementara di perangkat ini"
            >
                Offline — jawaban disimpan lokal
            </span>
            <button
                v-else-if="saveError"
                type="button"
                class="rounded-full bg-error-container px-2.5 py-1 text-[11px] font-semibold text-on-error-container transition-colors hover:bg-error-container/80"
                title="Coba simpan jawaban lagi"
                @click="$emit('retry-save')"
            >
                Gagal menyimpan — coba lagi
            </button>
        </div>
    </div>
</template>
