<script setup>
import { computed } from 'vue';
import { IconClock, IconHourglass } from '@tabler/icons-vue';

const props = defineProps({
    sectionRemainingSeconds: { type: Number, default: 0 },
    sectionDurationSeconds: { type: Number, default: 0 },
    totalRemainingSeconds: { type: Number, default: 0 },
    totalDurationSeconds: { type: Number, default: 0 },
    sectionIsWarning: { type: Boolean, default: false },
    sectionIsDanger: { type: Boolean, default: false },
    totalIsWarning: { type: Boolean, default: false },
    totalIsDanger: { type: Boolean, default: false },
    showTotal: { type: Boolean, default: true },
    theme: { type: String, default: 'light' },
});

const temaGelap = computed(() => props.theme === 'dark');

const labelClass = computed(() => (
    temaGelap.value ? 'text-on-primary-container/70' : 'text-text-muted'
));

const dividerClass = computed(() => (
    temaGelap.value ? 'bg-on-primary-container/20' : 'bg-outline-variant/60'
));

function formatWaktu(detikMentah) {
    const totalDetik = Math.max(0, Math.floor(Number(detikMentah) || 0));
    const jam = Math.floor(totalDetik / 3600);
    const menit = Math.floor((totalDetik % 3600) / 60);
    const detik = totalDetik % 60;
    const duaDigit = (nilai) => String(nilai).padStart(2, '0');

    return jam > 0
        ? `${jam}:${duaDigit(menit)}:${duaDigit(detik)}`
        : `${duaDigit(menit)}:${duaDigit(detik)}`;
}

function waktuClass(isWarning, isDanger) {
    if (isDanger) return 'text-error-red';
    if (isWarning) return 'text-warning';

    return temaGelap.value ? 'text-on-primary-container' : 'text-text-heading';
}

const sectionTimeClass = computed(() => waktuClass(props.sectionIsWarning, props.sectionIsDanger));
const totalTimeClass = computed(() => waktuClass(props.totalIsWarning, props.totalIsDanger));

const sectionLabel = computed(
    () => `Section time remaining: ${formatWaktu(props.sectionRemainingSeconds)} of ${formatWaktu(props.sectionDurationSeconds)}`,
);

const totalLabel = computed(
    () => `Total time remaining: ${formatWaktu(props.totalRemainingSeconds)} of ${formatWaktu(props.totalDurationSeconds)}`,
);
</script>

<template>
    <div
        class="flex min-w-0 items-center gap-2 whitespace-nowrap"
        role="group"
        aria-label="Examination time summary"
    >
        <div
            class="flex items-center gap-1.5"
            role="group"
            :aria-label="sectionLabel"
            :title="sectionLabel"
        >
            <IconClock :size="14" :class="sectionTimeClass" />
            <span class="hidden text-[10px] font-semibold uppercase tracking-wider md:inline" :class="labelClass">
                Section
            </span>
            <span class="font-mono text-[13px] font-bold tabular-nums sm:text-label-md" :class="sectionTimeClass">
                {{ formatWaktu(sectionRemainingSeconds) }}
            </span>
        </div>

        <template v-if="showTotal">
            <span class="h-4 w-px shrink-0" :class="dividerClass" aria-hidden="true"></span>

            <div
                class="flex items-center gap-1.5"
                role="group"
                :aria-label="totalLabel"
                :title="totalLabel"
            >
                <IconHourglass :size="14" :class="totalTimeClass" />
                <span class="hidden text-[10px] font-semibold uppercase tracking-wider md:inline" :class="labelClass">
                    Total
                </span>
                <span class="font-mono text-[13px] font-bold tabular-nums sm:text-label-md" :class="totalTimeClass">
                    {{ formatWaktu(totalRemainingSeconds) }}
                </span>
            </div>
        </template>
    </div>
</template>
