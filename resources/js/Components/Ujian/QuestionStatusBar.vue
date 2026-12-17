<script setup>
defineProps({
    currentNumber: { type: Number, default: 0 },
    totalQuestions: { type: Number, default: 0 },
    answered: { type: Number, default: 0 },
    total: { type: Number, default: 0 },
    isOffline: { type: Boolean, default: false },
    saveError: { type: Boolean, default: false },
});

defineEmits(['retry-save']);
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
                of {{ totalQuestions }} questions
            </span>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <span class="whitespace-nowrap text-[13px] text-text-muted">
                Answered
                <strong class="font-semibold text-text-heading">{{ answered }}/{{ total }}</strong>
            </span>

            <span v-if="isOffline"
                class="rounded-full bg-warning-container px-2.5 py-1 text-[11px] font-semibold text-on-warning-container"
                title="Answers are temporarily stored on this device"
            >
                Offline — answers are stored locally
            </span>
            <button
                v-else-if="saveError"
                type="button"
                class="rounded-full bg-error-container px-2.5 py-1 text-[11px] font-semibold text-on-error-container transition-colors hover:bg-error-container/80"
                title="Try saving your answers again"
                @click="$emit('retry-save')"
            >
                Saving failed — try again
            </button>
        </div>
    </div>
</template>
