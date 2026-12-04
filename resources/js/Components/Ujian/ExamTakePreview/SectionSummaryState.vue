<script setup>
import { computed } from "vue";
import {
    IconAlertTriangle,
    IconArrowLeft,
    IconArrowRight,
    IconCircleCheck,
} from "@tabler/icons-vue";

const props = defineProps({
    summary: { type: Object, required: true },
    canGoPrev: { type: Boolean, default: false },
});

const emit = defineEmits(["previous", "next"]);

const remaining = computed(() =>
    Math.max(
        0,
        Number(props.summary.total || 0) - Number(props.summary.answered || 0),
    ),
);

const nextLabel = computed(() => {
    if (!props.summary.complete) {
        return `Kerjakan ${remaining.value} soal tersisa`;
    }

    if (props.summary.isLastSection) {
        return "Selesaikan Demo";
    }

    return props.summary.nextSectionName
        ? `Lanjut ke ${props.summary.nextSectionName}`
        : "Lanjut";
});

function partComplete(part) {
    const total = Number(part.total || 0);

    return total > 0 && Number(part.answered || 0) >= total;
}

function partPercent(part) {
    const total = Number(part.total || 0);

    if (!total) return 0;

    return Math.min(
        100,
        Math.round((Number(part.answered || 0) / total) * 100),
    );
}
</script>

<template>
    <div
        class="w-full max-w-3xl overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-white shadow-standard dark:bg-surface-container"
    >
        <div
            class="flex items-center justify-between gap-4 bg-primary px-5 py-3.5 text-on-primary dark:bg-primary-container dark:text-on-primary-container"
        >
            <div class="min-w-0">
                <span
                    class="block text-xs font-semibold uppercase tracking-widest opacity-70"
                    >Ringkasan Section</span
                >
                <h1 class="truncate text-title-lg font-bold">
                    {{ summary.nama }}
                </h1>
            </div>
            <div class="shrink-0 text-right">
                <span
                    class="block text-xs font-semibold uppercase tracking-widest opacity-70"
                    >Terjawab</span
                >
                <p class="text-lg font-bold tabular-nums">
                    {{ summary.answered }}/{{ summary.total }}
                </p>
            </div>
        </div>

        <div class="px-5 py-4">
            <div
                class="mb-4 flex items-start gap-2.5 rounded-xl border px-3 py-2.5"
                :class="
                    summary.complete
                        ? 'border-success/30 bg-success-container text-on-success-container'
                        : 'border-warning/30 bg-warning-container text-on-warning-container'
                "
            >
                <IconCircleCheck
                    v-if="summary.complete"
                    :size="18"
                    class="mt-0.5 shrink-0"
                />
                <IconAlertTriangle v-else :size="18" class="mt-0.5 shrink-0" />
                <div class="min-w-0">
                    <p class="text-sm font-semibold">
                        {{
                            summary.complete
                                ? "Section selesai"
                                : "Section belum selesai"
                        }}
                    </p>
                    <p class="text-xs leading-snug">
                        <template v-if="summary.complete">
                            Semua soal {{ summary.nama }} sudah terjawab.
                        </template>
                        <template v-else>
                            Masih ada {{ remaining }} soal yang belum terjawab.
                            Selesaikan semua soal sebelum lanjut ke section
                            berikutnya.
                        </template>
                    </p>
                </div>
            </div>

            <div
                class="mb-4 overflow-hidden rounded-xl border border-outline-variant/40"
            >
                <div
                    class="flex items-center justify-between gap-3 bg-surface-container-low/50 px-3 py-2"
                >
                    <p
                        class="text-xs font-semibold uppercase tracking-wider text-text-muted"
                    >
                        Part
                    </p>
                    <span
                        class="shrink-0 rounded-full bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary"
                    >
                        {{ summary.parts.length }} part
                    </span>
                </div>
                <div class="divide-y divide-outline-variant/30">
                    <div
                        v-for="(part, index) in summary.parts"
                        :key="part.key"
                        class="flex min-w-0 items-center gap-3 bg-surface-white px-3 py-2.5 dark:bg-surface-container"
                    >
                        <BaseIconBadge :size="28" class="text-xs font-bold">
                            <IconCircleCheck
                                v-if="partComplete(part)"
                                :size="15"
                            />
                            <template v-else>{{ index + 1 }}</template>
                        </BaseIconBadge>
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-sm font-semibold text-text-heading"
                            >
                                {{ part.nama }}
                            </p>
                            <div
                                class="mt-1 h-1.5 overflow-hidden rounded-full bg-track-neutral"
                            >
                                <div
                                    class="h-full rounded-full transition-[width] duration-300 motion-reduce:transition-none"
                                    :class="
                                        partComplete(part)
                                            ? 'bg-success'
                                            : 'bg-primary'
                                    "
                                    :style="{ width: `${partPercent(part)}%` }"
                                ></div>
                            </div>
                        </div>
                        <span
                            class="shrink-0 rounded-full border border-outline-variant/50 bg-surface-container-low px-2 py-1 text-xs font-semibold tabular-nums"
                            :class="
                                partComplete(part)
                                    ? 'text-success'
                                    : 'text-text-heading'
                            "
                        >
                            {{ part.answered }}/{{ part.total }}
                        </span>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-wrap items-center justify-end gap-2 border-t border-outline-variant/40 pt-3"
            >
                <button
                    v-if="canGoPrev"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full border border-outline-variant bg-surface-white px-3.5 py-2 text-xs font-semibold text-text-heading transition-all hover:bg-surface-container-low"
                    @click="emit('previous')"
                >
                    <IconArrowLeft :size="14" /> Kembali
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-accent px-3.5 py-2 text-xs font-semibold text-on-accent shadow-md transition-all duration-150 hover:bg-accent/90 active:scale-[0.98]"
                    @click="emit('next')"
                >
                    {{ nextLabel }}
                    <IconArrowRight v-if="summary.complete" :size="14" />
                    <IconAlertTriangle v-else :size="14" />
                </button>
            </div>
        </div>
    </div>
</template>
