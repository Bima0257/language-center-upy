<script setup>
import RingkasanWaktuUjian from '@/Layouts/Ujian/Components/RingkasanWaktuUjian.vue';
import ConfirmDialog from '@/Components/Shared/ConfirmDialog.vue';
import { IconMoon, IconSun } from '@tabler/icons-vue';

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
});

defineEmits(['toggle-theme']);
</script>

<template>
    <div class="min-h-screen bg-canvas">
        <header
            class="fixed inset-x-0 top-0 z-50 flex items-center"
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
                class="mx-auto flex w-full max-w-[1480px] items-center"
                :class="compactHeader ? 'gap-3' : 'gap-5'"
            >
                <slot name="header">
                    <div class="flex min-w-0 flex-1 items-center">
                        <span
                            class="truncate font-body-md text-body-md font-bold"
                            :class="softHeader || surfaceHeader ? 'text-text-heading' : 'text-on-primary-container'"
                        >{{ title }}</span>
                    </div>
                    <div class="ml-auto flex shrink-0 items-center gap-2 sm:gap-3">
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
                            class="flex items-center gap-2 text-label-md"
                            :class="softHeader || surfaceHeader ? 'text-text-muted' : 'text-on-primary-container/80'"
                        >
                            <span
                                class="w-2 h-2 rounded-full bg-success inline-block animate-pulse"
                            ></span>
                            <span class="hidden sm:inline">{{ sesiUjian.pengguna?.name || 'Peserta' }}</span>
                        </div>
                        <button
                            v-if="showThemeToggle"
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-1 font-semibold"
                            :class="softHeader || surfaceHeader
                                ? 'text-text-muted hover:bg-surface-container-high hover:text-text-heading'
                                : 'text-on-primary-container/80 hover:bg-on-primary-container/10'"
                            :aria-label="themeMode === 'dark' ? 'Gunakan mode terang' : 'Gunakan mode gelap'"
                            :title="themeMode === 'dark' ? 'Mode terang' : 'Mode gelap'"
                            @click="$emit('toggle-theme')"
                        >
                            <IconSun v-if="themeMode === 'dark'" :size="19" />
                            <IconMoon v-else :size="19" />
                        </button>
                    </div>
                </slot>
            </div>
        </header>
        <main
            class="h-screen overflow-hidden flex flex-col"
            :class="compactHeader ? 'pt-14' : largeHeader ? 'pt-20' : 'pt-16'"
        >
            <div class="flex-1 overflow-hidden flex">
                <div class="flex-1 overflow-hidden">
                    <slot />
                </div>
                <aside
                    v-if="$slots.sidebar"
                    class="w-32 bg-surface-white border-l border-outline-variant flex flex-col items-center py-5 px-3 gap-3"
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
