<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconCheck, IconLogout } from '@tabler/icons-vue';

const props = defineProps({
    currentStep: { type: Number, default: 2 },
    showSteps: { type: Boolean, default: true },
});

const steps = ['Buat Akun', 'Verifikasi Email', 'Lengkapi Identitas'];

const indeksAktif = computed(() => Math.min(Math.max(props.currentStep, 0), steps.length - 1));

const daftarLangkah = computed(() => steps.map((label, index) => ({
    label,
    nomor: index + 1,
    status: index < indeksAktif.value
        ? 'selesai'
        : index === indeksAktif.value ? 'aktif' : 'menunggu',
})));

const langkahAktif = computed(() => daftarLangkah.value[indeksAktif.value]);
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-surface">
        <header class="w-full border-b border-outline-variant bg-surface-white">
            <div class="mx-auto flex h-16 w-full max-w-[1440px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-10">
                <Link
                    href="/"
                    class="flex shrink-0 items-center gap-2 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2"
                    title="UPY Language Test"
                    aria-label="Kembali ke UPY Language Test"
                >
                    <img
                        src="/assets/image/brand/logo-upy.png"
                        alt="Logo UPY Language Test"
                        class="h-8 w-8 object-contain"
                    />
                    <span class="hidden text-[15px] font-semibold leading-tight text-text-heading lg:inline">
                        UPY Language Test
                    </span>
                </Link>

                <div v-if="showSteps" class="min-w-0 flex-1">
                    <ol class="hidden items-center justify-center md:flex" aria-label="Langkah registrasi">
                        <li
                            v-for="(langkah, index) in daftarLangkah"
                            :key="langkah.label"
                            class="flex items-center"
                        >
                            <div
                                class="flex items-center gap-2"
                                :aria-current="langkah.status === 'aktif' ? 'step' : undefined"
                            >
                                <span
                                    v-if="langkah.status === 'selesai'"
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-success text-on-success"
                                >
                                    <IconCheck :size="14" :stroke="2.5" aria-hidden="true" />
                                </span>
                                <span
                                    v-else
                                    class="flex shrink-0 items-center justify-center rounded-full text-[12px]"
                                    :class="langkah.status === 'aktif'
                                        ? 'h-7 w-7 border-2 border-primary font-semibold text-primary dark:border-accent dark:text-accent'
                                        : 'h-6 w-6 border border-outline-variant font-medium text-text-muted'"
                                >
                                    {{ langkah.nomor }}
                                </span>
                                <span
                                    class="text-[13px]"
                                    :class="langkah.status === 'aktif'
                                        ? 'font-semibold text-text-heading'
                                        : langkah.status === 'selesai'
                                            ? 'font-medium text-text-body'
                                            : 'text-text-muted'"
                                >
                                    {{ langkah.label }}
                                </span>
                            </div>
                            <span
                                v-if="index < daftarLangkah.length - 1"
                                class="mx-3 h-px w-8 bg-outline-variant"
                                aria-hidden="true"
                            ></span>
                        </li>
                    </ol>

                    <div class="flex min-w-0 items-center justify-center gap-2 md:hidden">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-primary text-[12px] font-semibold text-primary dark:border-accent dark:text-accent">
                            {{ langkahAktif.nomor }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-[13px] leading-tight text-text-muted">
                                Langkah {{ langkahAktif.nomor }} dari {{ daftarLangkah.length }}
                            </p>
                            <p class="truncate text-[13px] font-semibold leading-tight text-text-heading">
                                {{ langkahAktif.label }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <span class="hidden h-6 w-px bg-outline-variant sm:block" aria-hidden="true"></span>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="inline-flex h-9 items-center gap-2 rounded-md px-2 text-[14px] font-medium text-text-body transition-colors hover:bg-surface-container-low hover:text-error-red focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2 sm:px-3"
                    >
                        <IconLogout :size="17" :stroke="1.75" aria-hidden="true" />
                        <span>Keluar</span>
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1 bg-surface">
            <slot />
        </main>
    </div>
</template>
