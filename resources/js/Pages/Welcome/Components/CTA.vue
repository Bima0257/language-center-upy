<script setup>
import { IconArrowRight } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
</script>

<template>
    <section class="mb-16 w-full" aria-labelledby="cta-heading">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-3xl">
                <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

                <h2
                    id="cta-heading"
                    class="mt-3 text-[26px] font-bold leading-tight text-text-heading sm:text-[30px] lg:text-[34px]"
                >
                    Siap Melangkah ke Tahap Berikutnya?
                </h2>
                <p class="mt-3 text-[14px] leading-relaxed text-text-muted md:text-[15px]">
                    Mulai perjalanan Anda menuju kompetensi bahasa Inggris yang lebih baik. Temukan program tes yang sesuai dan daftarkan diri Anda sekarang.
                </p>
            </div>

            <div class="flex shrink-0 flex-col gap-3 sm:flex-row sm:flex-wrap lg:justify-end">
                <BaseButton
                    :href="route('register')"
                    variant="primary"
                    shape="pill"
                    size="xs"
                    class="group/cta h-11 w-full sm:w-auto"
                >
                    Daftar Sekarang
                    <IconArrowRight
                        :size="16"
                        class="transition-transform duration-150 group-hover/cta:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none"
                        aria-hidden="true"
                    />
                </BaseButton>

                <a
                    href="#program-tes"
                    class="inline-flex h-11 w-full items-center justify-center rounded-full border border-outline-variant bg-transparent px-5 text-label-md font-semibold text-text-heading transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2 sm:w-auto"
                >
                    Lihat Program Tes
                </a>
            </div>
        </div>
    </section>
</template>
