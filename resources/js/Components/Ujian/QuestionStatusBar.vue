<script setup>
import { IconInfoCircle } from '@tabler/icons-vue';

defineProps({
    currentNumber: { type: Number, default: 0 },
    totalQuestions: { type: Number, default: 0 },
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
        class="exam-question-meta flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-outline-variant/40 px-4 py-3 text-[13px] text-text-muted sm:px-5 lg:px-6"
    >
        <div class="flex min-w-0 items-center gap-2.5">
            <span
                class="flex h-[30px] min-w-[30px] shrink-0 items-center justify-center rounded-full bg-primary px-2 text-xs font-bold tabular-nums text-on-primary"
            >
                {{ currentNumber }}
            </span>
            <span class="truncate text-[13px] text-text-muted">
                dari {{ totalQuestions }} soal
            </span>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <span class="whitespace-nowrap text-[13px] text-text-muted">
                Terjawab
                <strong class="font-semibold text-text-heading">{{ answered }}/{{ total }}</strong>
            </span>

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
