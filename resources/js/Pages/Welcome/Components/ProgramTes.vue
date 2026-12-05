<script setup>
import { IconArrowRight, IconClock, IconFileText } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

defineProps({
    programs: { type: Array, default: () => [] },
});
</script>

<template>
    <section id="program-tes" class="w-full mb-16 scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="program-tes-heading">
        <div class="mb-6">
            <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

            <h2 id="program-tes-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                Program Tes yang Tersedia
            </h2>
            <p class="mt-1.5 max-w-3xl text-[14px] leading-relaxed text-text-muted">
                Daftar program tes yang dapat Anda ikuti sesuai kebutuhan akademik maupun profesional.
            </p>
        </div>

        <div class="space-y-4">
            <article v-for="program in programs" :key="program.id">
                <BaseCard
                    :padding="false"
                    class="flex flex-col gap-4 p-5 transition-colors duration-200 hover:border-primary/40 md:flex-row md:items-center md:gap-6 md:p-6"
                >
                    <div class="flex min-w-0 flex-1 items-start gap-4 md:items-center md:gap-6">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary md:h-14 md:w-14"
                            aria-hidden="true"
                        >
                            <IconFileText :size="24" stroke="1.5" />
                        </div>

                        <span
                            class="hidden w-px shrink-0 self-stretch bg-outline-variant/60 md:block"
                            aria-hidden="true"
                        />

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <h3 class="break-words text-title-lg font-semibold text-text-heading">
                                    {{ program.nama }}
                                </h3>

                                <span class="inline-flex h-6 items-center rounded-md border border-outline-variant/60 bg-surface-container-low px-2 text-[13px] font-medium text-text-muted">
                                    {{ program.jumlah_section }}
                                    {{ program.jumlah_section === 1 ? 'Section' : 'Sections' }}
                                </span>

                                <span class="inline-flex items-center gap-1.5 text-[13px] text-text-muted">
                                    <IconClock :size="14" />
                                    {{ program.total_durasi_menit }} menit
                                </span>
                            </div>

                            <p
                                v-if="program.deskripsi"
                                class="mt-2 break-words text-[14px] leading-relaxed text-text-muted"
                            >
                                {{ program.deskripsi }}
                            </p>

                            <ul v-if="program.sections.length" class="mt-3 flex flex-wrap gap-2">
                                <li
                                    v-for="section in program.sections"
                                    :key="section.id"
                                    class="inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-md border border-outline-variant/60 px-2.5 py-1 text-[13px] leading-tight text-text-body"
                                >
                                    <IconFileText :size="13" class="shrink-0 text-text-muted" aria-hidden="true" />
                                    <span class="min-w-0 break-words">{{ section.nama }}</span>
                                    <span class="whitespace-nowrap text-text-muted">
                                        · {{ section.durasi_menit }} menit
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <BaseButton
                        :href="route('program-tes.detail', program.id)"
                        variant="primary"
                        shape="rounded"
                        size="sm"
                        class="group h-10 w-full shrink-0 px-4 md:w-auto"
                    >
                        Lihat Detail
                        <IconArrowRight
                            :size="17"
                            class="transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none"
                        />
                    </BaseButton>
                </BaseCard>
            </article>
        </div>
    </section>
</template>
