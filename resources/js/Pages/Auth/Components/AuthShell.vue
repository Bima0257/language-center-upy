<script setup>
import { Link } from '@inertiajs/vue3';
import { IconArrowLeft, IconMoon, IconSun } from '@tabler/icons-vue';
import { useTheme } from '@/Composables/useTheme';
import AuthBrandPanel from './AuthBrandPanel.vue';

const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <div class="relative min-h-dvh overflow-x-clip bg-surface">
        <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-24 -top-32 h-[420px] w-[420px] rounded-full bg-pastel-blue/50 blur-3xl"></div>
            <div class="absolute -bottom-40 -left-24 h-[380px] w-[380px] rounded-full bg-pastel-purple/50 blur-3xl"></div>
            <div class="absolute -top-48 left-1/3 h-[560px] w-[560px] rounded-full border border-outline-variant/30"></div>
        </div>

        <div class="absolute right-4 top-4 z-30 flex items-center gap-2 rounded-full border border-outline-variant/50 bg-surface-white/90 p-1 shadow-xs backdrop-blur-sm sm:right-6 sm:top-5">
            <Link
                href="/"
                title="Kembali ke landing page"
                aria-label="Kembali ke landing page"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-surface-container-high bg-surface-white text-text-body transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-1"
            >
                <IconArrowLeft :size="18" />
            </Link>

            <BaseIconButton
                :size="40"
                variant="outline"
                :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
                :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                @click="toggleTheme"
            >
                <IconSun
                    v-if="isDark"
                    :size="18"
                    class="transition-transform hover:rotate-90"
                />
                <IconMoon
                    v-else
                    :size="18"
                    class="transition-transform hover:rotate-12"
                />
            </BaseIconButton>
        </div>

        <main class="auth-shell relative mx-auto flex min-h-dvh w-full max-w-[1440px] items-start px-4 pb-5 pt-20 sm:px-8 sm:pt-24 lg:h-dvh lg:items-center lg:px-app-margin lg:py-6">
            <div class="grid w-full grid-cols-1 items-center gap-10 lg:h-full lg:grid-cols-2 lg:items-stretch lg:gap-card-gap xl:gap-16">
                <AuthBrandPanel />

                <section class="flex justify-center">
                    <div class="auth-card w-full max-w-[480px] rounded-2xl border border-outline-variant/60 bg-surface-white p-6 shadow-standard sm:p-7 lg:my-auto">
                        <slot />
                    </div>
                </section>
            </div>
        </main>
    </div>
</template>

<style scoped>
@media (max-height: 650px) and (min-width: 1024px) {
    .auth-shell {
        padding-top: 1rem;
        padding-bottom: 1rem;
    }

    .auth-card {
        padding: 1.25rem;
    }

    .auth-shell :deep(.auth-form) {
        gap: 0.625rem;
    }

    .auth-shell :deep(.auth-divider) {
        margin-top: 0.75rem;
        margin-bottom: 0.75rem;
    }

    .auth-shell :deep(.auth-footer) {
        margin-top: 0.25rem;
    }
}
</style>
