<script setup>
import { IconArrowRight } from '@tabler/icons-vue';
import { ikonKeunggulan } from '@/constants/keunggulan';

defineProps({
    items: { type: Array, default: () => [] },
});
</script>

<template>
    <section id="platform-advantages" class="w-full mb-16 scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="platform-advantages-heading">
        <div class="mb-7 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

                <h2 id="platform-advantages-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                    Keunggulan Platform
                </h2>
                <p class="mt-1.5 max-w-3xl text-[14px] leading-relaxed text-text-muted">
                    Nikmati pengalaman tes bahasa Inggris yang lebih modern, terstruktur, dan efisien dalam satu platform.
                </p>
            </div>

            <a
                href="#program-tes"
                class="group inline-flex min-h-11 shrink-0 items-center gap-1.5 self-start rounded-md text-[14px] font-semibold text-primary transition-colors hover:text-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2 sm:min-h-0 sm:self-auto"
            >
                Lihat Program Tes
                <IconArrowRight
                    :size="16"
                    class="transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none"
                    aria-hidden="true"
                />
            </a>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4">
            <div
                v-for="item in items"
                :key="item.id"
                class="flex h-full items-center gap-3 rounded-xl border border-outline-variant/60 bg-surface-white p-4 sm:gap-4 lg:p-5"
            >
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary sm:h-10 sm:w-10 md:h-11 md:w-11 lg:h-12 lg:w-12"
                    aria-hidden="true"
                >
                    <component :is="ikonKeunggulan(item.ikon)" :size="22" stroke="1.5" />
                </div>

                <div class="min-w-0">
                    <h3 class="break-words text-[17px] font-semibold leading-snug text-text-heading">
                        {{ item.judul }}
                    </h3>
                    <p class="mt-1 break-words text-[13px] leading-[1.6] text-text-muted">
                        {{ item.deskripsi }}
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
