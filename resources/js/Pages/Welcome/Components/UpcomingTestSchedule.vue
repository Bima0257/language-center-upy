<script setup>
import { Link } from '@inertiajs/vue3';
import { IconArrowRight, IconCalendarEvent, IconClock, IconUsers } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

defineProps({
    jadwal: { type: Array, default: () => [] },
});
</script>

<template>
    <section id="jadwal-tes" class="mb-16 w-full scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="jadwal-tes-heading">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

                <h2 id="jadwal-tes-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                    Jadwal Tes Mendatang
                </h2>
                <p class="mt-1.5 max-w-3xl text-[14px] leading-relaxed text-text-muted">
                    Jadwal tes yang akan datang dan tersedia untuk pendaftaran.
                </p>
            </div>

            <Link
                :href="route('ujian.jadwal')"
                class="group hidden min-h-11 shrink-0 items-center gap-1.5 self-start rounded-md text-[14px] font-semibold text-primary transition-colors hover:text-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2 sm:inline-flex sm:min-h-0 sm:self-auto"
            >
                Lihat Semua Jadwal
                <IconArrowRight
                    :size="16"
                    class="transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none"
                    aria-hidden="true"
                />
            </Link>
        </div>

        <ul v-if="jadwal.length" class="space-y-2.5">
            <li v-for="item in jadwal" :key="item.id">
                <article :aria-labelledby="`jadwal-program-${item.id}`">
                    <BaseCard
                        :padding="false"
                        class="p-4 transition-colors duration-150 hover:border-primary/40 motion-reduce:transition-none md:p-5 lg:min-h-[84px]"
                    >
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-[minmax(0,2.3fr)_minmax(0,3fr)_minmax(0,1.7fr)_minmax(0,1.6fr)_150px] lg:items-center lg:gap-5">
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                    aria-hidden="true"
                                >
                                    <IconCalendarEvent :size="20" stroke="1.5" />
                                </div>

                                <div class="min-w-0">
                                    <time
                                        :datetime="item.tanggal"
                                        class="block text-[15px] font-semibold leading-snug text-text-heading"
                                    >
                                        {{ item.tanggal_label }}
                                    </time>
                                    <p class="mt-0.5 text-[12px] leading-snug text-text-muted">
                                        {{ item.hari_label }}
                                    </p>
                                </div>
                            </div>

                            <div class="min-w-0 lg:border-l lg:border-outline-variant/60 lg:pl-5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex h-5 items-center rounded-md bg-primary/10 px-2 text-[11px] font-semibold uppercase tracking-wide text-primary">
                                        {{ item.program_kode }}
                                    </span>
                                    <h3
                                        :id="`jadwal-program-${item.id}`"
                                        class="min-w-0 break-words text-[14px] font-semibold leading-snug text-text-heading"
                                    >
                                        {{ item.program_nama }}
                                    </h3>
                                </div>
                                <p
                                    v-if="item.periode_judul"
                                    class="mt-1 break-words text-[12px] leading-snug text-text-muted"
                                >
                                    {{ item.periode_judul }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 md:col-span-2 lg:contents">
                                <div class="flex min-w-0 items-center gap-1.5 lg:border-l lg:border-outline-variant/60 lg:pl-5">
                                    <IconClock
                                        :size="16"
                                        class="shrink-0 text-text-muted"
                                        stroke="1.5"
                                        aria-hidden="true"
                                    />
                                    <span class="whitespace-nowrap text-[13px] tabular-nums text-text-body">
                                        {{ item.waktu_label }}
                                    </span>
                                </div>

                                <div
                                    class="flex min-w-0 items-center gap-1.5 lg:border-l lg:border-outline-variant/60 lg:pl-5"
                                    :class="{
                                        'text-text-muted': item.kuota_status === 'tersedia',
                                        'text-warning': item.kuota_status === 'hampir_penuh',
                                        'text-error-red': item.kuota_status === 'penuh',
                                    }"
                                >
                                    <IconUsers :size="16" class="shrink-0" stroke="1.5" aria-hidden="true" />
                                    <span class="whitespace-nowrap text-[13px] tabular-nums">
                                        {{ item.label_kuota }}
                                    </span>
                                </div>
                            </div>

                            <div class="md:col-span-2 lg:col-span-1 lg:justify-self-end">
                                <BaseButton
                                    v-if="item.bisa_daftar"
                                    :href="route('ujian.pendaftaran.daftar', { slot_ujian_id: item.id })"
                                    variant="primary"
                                    shape="rounded"
                                    size="sm"
                                    class="group/cta h-11 w-full whitespace-nowrap px-4 lg:h-9 lg:w-[150px]"
                                >
                                    {{ item.label_tombol }}
                                    <IconArrowRight
                                        :size="16"
                                        class="transition-transform duration-150 group-hover/cta:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none"
                                        aria-hidden="true"
                                    />
                                </BaseButton>
                                <BaseButton
                                    v-else
                                    type="button"
                                    variant="secondary"
                                    shape="rounded"
                                    size="sm"
                                    class="h-11 w-full whitespace-nowrap px-4 lg:h-9 lg:w-[150px]"
                                    disabled
                                >
                                    {{ item.label_tombol }}
                                </BaseButton>
                            </div>
                        </div>
                    </BaseCard>
                </article>
            </li>
        </ul>

        <div v-else class="rounded-xl border border-outline-variant/60 bg-surface-container-low/40 p-5">
            <h3 class="text-[15px] font-semibold text-text-heading">Belum Ada Jadwal Tes</h3>
            <p class="mt-1 max-w-2xl text-[13px] leading-relaxed text-text-muted">
                Saat ini belum tersedia jadwal tes yang dapat diikuti. Silakan periksa kembali secara berkala.
            </p>
        </div>

        <Link
            :href="route('ujian.jadwal')"
            class="group mt-4 inline-flex min-h-11 items-center gap-1.5 rounded-md text-[14px] font-semibold text-primary transition-colors hover:text-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2 sm:hidden"
        >
            Lihat Semua Jadwal
            <IconArrowRight
                :size="16"
                class="transition-transform duration-150 group-hover:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none"
                aria-hidden="true"
            />
        </Link>
    </section>
</template>
