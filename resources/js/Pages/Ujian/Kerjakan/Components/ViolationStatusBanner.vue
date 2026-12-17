<script setup>
import { computed } from 'vue';
import { IconAlertTriangle } from '@tabler/icons-vue';

const props = defineProps({
    strikeCount: { type: Number, default: 0 },
    batasPelanggaran: { type: Number, default: 3 },
    sesiResmi: { type: Boolean, default: true },
});

const terlampaui = computed(() => props.strikeCount > props.batasPelanggaran);
const sisaToleransi = computed(() => Math.max(0, props.batasPelanggaran - props.strikeCount));

const judul = computed(() => (
    terlampaui.value
        ? `Violation limit exceeded (${props.strikeCount}/${props.batasPelanggaran}).`
        : `Violations ${props.strikeCount}/${props.batasPelanggaran} — remaining tolerance ${sisaToleransi.value}.`
));

const keterangan = computed(() => {
    if (terlampaui.value) {
        return props.sesiResmi
            ? 'The session has been flagged and is awaiting the proctor\'s decision.'
            : 'The maximum limit has been exceeded. The violation will still be recorded.';
    }

    return props.sesiResmi
        ? 'Exceeding the limit will flag the session for proctor review.'
        : 'The violation will still be recorded.';
});
</script>

<template>
    <div
        v-if="props.strikeCount > 0"
        class="shrink-0 px-3 pt-2 sm:px-4 lg:px-5"
    >
        <div
            class="mx-auto flex w-full max-w-[1480px] items-start gap-2.5 rounded-2xl border px-3 py-2.5 text-xs sm:px-4 sm:text-label-md"
            :class="
                terlampaui
                    ? 'border-error-red/30 bg-error-container/60 text-on-error-container'
                    : 'border-warning/30 bg-warning-container/60 text-on-warning-container'
            "
            role="status"
            aria-live="polite"
        >
            <IconAlertTriangle :size="18" class="mt-0.5 shrink-0 sm:mt-0" aria-hidden="true" />
            <div class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                <p class="font-semibold sm:whitespace-nowrap">
                    {{ judul }}
                </p>
                <p class="text-xs leading-snug opacity-90 sm:text-right">
                    {{ keterangan }}
                </p>
            </div>
        </div>
    </div>
</template>
