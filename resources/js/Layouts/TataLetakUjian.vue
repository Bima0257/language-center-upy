<script setup>
import { Link } from '@inertiajs/vue3';
import RingkasanWaktuUjian from '@/Layouts/Ujian/Components/RingkasanWaktuUjian.vue';
import ConfirmDialog from '@/Components/Shared/ConfirmDialog.vue';
import { IconArrowLeft, IconMaximize, IconMinimize, IconMoon, IconSun } from '@tabler/icons-vue';

defineProps({
    sesiUjian: { type: Object, required: true },
    title: { type: String, default: '' },
    remainingSeconds: { type: Number, default: 0 },
    minutes: { type: Number, default: 0 },
    seconds: { type: Number, default: 0 },
    isWarning: { type: Boolean, default: false },
    isDanger: { type: Boolean, default: false },
    totalRemainingSeconds: { type: Number, default: 0 },
    totalMinutes: { type: Number, default: 0 },
    totalSeconds: { type: Number, default: 0 },
    sectionDurationSeconds: { type: Number, default: 0 },
    totalDurationSeconds: { type: Number, default: 0 },
    showTotalTimer: { type: Boolean, default: false },
    totalIsWarning: { type: Boolean, default: false },
    totalIsDanger: { type: Boolean, default: false },
    showTimer: { type: Boolean, default: true },
    softHeader: { type: Boolean, default: false },
    showThemeToggle: { type: Boolean, default: false },
    themeMode: { type: String, default: 'light' },
    largeHeader: { type: Boolean, default: false },
    compactHeader: { type: Boolean, default: false },
    surfaceHeader: { type: Boolean, default: false },
    primaryHeader: { type: Boolean, default: false },
    darkHeader: { type: Boolean, default: false },
    backUrl: { type: String, default: null },
    backTitle: { type: String, default: 'Back' },
    badge: { type: String, default: '' },
    showFullscreen: { type: Boolean, default: false },
    isFullscreen: { type: Boolean, default: false },
});

defineEmits(['toggle-theme', 'toggle-fullscreen']);
</script>

<template>
    <div class="min-h-dvh w-full max-w-full overflow-x-hidden bg-canvas">
        <header
            class="fixed inset-x-0 top-0 z-50 flex w-full max-w-full min-w-0 items-center"
            :class="[
                compactHeader
                    ? 'h-14 px-4 sm:px-5'
                    : largeHeader
                        ? 'h-20 px-6'
                        : 'h-16 px-6',
                surfaceHeader
                    ? 'exam-header-surface'
                    : primaryHeader
                        ? 'exam-header-primary'
                    : darkHeader
                        ? 'exam-header-dark'
                        : softHeader
                            ? 'border-b border-outline-variant/60 bg-surface-container-low shadow-xs'
                            : 'bg-primary-container',
            ]"
        >
            <div
                class="mx-auto flex w-full max-w-[1480px] min-w-0 items-center"
                :class="compactHeader ? 'gap-3' : 'gap-5'"
            >
                <slot name="header">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <Link
                            v-if="backUrl"
                            :href="backUrl"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-outline-variant bg-surface-white text-text-body transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50"
                            :aria-label="backTitle"
                            :title="backTitle"
                        >
                            <IconArrowLeft :size="20" />
                        </Link>

                        <span
                            v-if="backUrl"
                            class="h-7 w-px shrink-0 bg-outline-variant"
                            aria-hidden="true"
                        ></span>

                        <div class="min-w-0">
                            <div class="flex min-w-0 items-center gap-2">
                                <span
                                    class="truncate text-base font-bold tracking-[-0.02em] sm:text-lg"
                                    :class="softHeader || surfaceHeader ? 'text-text-heading' : 'text-on-primary-container'"
                                >{{ title }}</span>
                                <span
                                    v-if="badge"
                                    class="shrink-0 rounded-full bg-pastel-peach px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-text-pastel"
                                >{{ badge }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="ml-auto flex min-w-0 items-center gap-2 sm:gap-3">
                        <RingkasanWaktuUjian
                            v-if="showTimer"
                            :section-remaining-seconds="remainingSeconds"
                            :section-duration-seconds="sectionDurationSeconds"
                            :total-remaining-seconds="totalRemainingSeconds"
                            :total-duration-seconds="totalDurationSeconds"
                            :section-is-warning="isWarning"
                            :section-is-danger="isDanger"
                            :total-is-warning="totalIsWarning"
                            :total-is-danger="totalIsDanger"
                            :show-total="showTotalTimer"
                            :theme="softHeader || surfaceHeader ? 'light' : 'dark'"
                        />
                        <div
                            class="flex min-w-0 items-center gap-2 text-label-md"
                            :class="softHeader || surfaceHeader ? 'text-text-muted' : 'text-on-primary-container/80'"
                        >
                            <span
                                class="w-2 h-2 shrink-0 rounded-full bg-success inline-block animate-pulse"
                            ></span>
                            <span class="hidden truncate lg:inline">{{ sesiUjian.pengguna?.name || 'Participant' }}</span>
                        </div>
                        <slot name="header-actions" />
                        <button
                            v-if="showThemeToggle"
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-1 font-semibold"
                            :class="softHeader || surfaceHeader
                                ? 'text-text-muted hover:bg-surface-container-high hover:text-text-heading'
                                : 'text-on-primary-container/80 hover:bg-on-primary-container/10'"
                            :aria-label="themeMode === 'dark' ? 'Use light mode' : 'Use dark mode'"
                            :title="themeMode === 'dark' ? 'Light Mode' : 'Dark Mode'"
                            @click="$emit('toggle-theme')"
                        >
                            <IconSun v-if="themeMode === 'dark'" :size="19" />
                            <IconMoon v-else :size="19" />
                        </button>
                        <button
                            v-if="showFullscreen"
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full text-text-muted transition-colors hover:bg-surface-container-high hover:text-text-heading focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 font-semibold"
                            :aria-label="isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen'"
                            :title="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"
                            @click="$emit('toggle-fullscreen')"
                        >
                            <IconMinimize v-if="isFullscreen" :size="18" />
                            <IconMaximize v-else :size="18" />
                        </button>
                    </div>
                </slot>
            </div>
        </header>
        <main
            class="flex h-dvh w-full max-w-full min-w-0 flex-col overflow-hidden"
            :class="compactHeader ? 'pt-14' : largeHeader ? 'pt-20' : 'pt-16'"
        >
            <div class="flex min-h-0 w-full max-w-full min-w-0 flex-1 overflow-hidden">
                <div class="min-h-0 min-w-0 max-w-full flex-1 overflow-hidden">
                    <slot />
                </div>
                <aside
                    v-if="$slots.sidebar"
                    class="w-32 shrink-0 bg-surface-white border-l border-outline-variant flex flex-col items-center py-5 px-3 gap-3"
                >
                    <slot name="sidebar" />
                </aside>
            </div>
            <slot name="footer" />
        </main>
        <ConfirmDialog />
    </div>
</template>

<style scoped>
.exam-header-surface {
    border-bottom: 1px solid color-mix(
        in srgb,
        var(--color-outline-variant) 72%,
        transparent
    );
    background-color: var(--color-surface-white);
}

.exam-header-primary {
    border-bottom: 1px solid color-mix(
        in srgb,
        var(--color-on-primary) 18%,
        transparent
    );
    background-color: var(--color-primary);
}

.dark .exam-header-primary {
    border-bottom-color: color-mix(
        in srgb,
        var(--color-on-primary-container) 18%,
        transparent
    );
    background-color: var(--color-primary-container);
}

.exam-header-dark {
    border-bottom: 1px solid color-mix(
        in srgb,
        var(--color-outline-variant) 58%,
        transparent
    );
    background-color: var(--color-primary-container);
}
</style>
