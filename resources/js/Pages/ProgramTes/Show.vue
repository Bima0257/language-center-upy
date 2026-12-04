<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowRight, IconChevronRight, IconClock, IconFileDescription, IconLayoutList } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseIconBadge from '@/Components/Base/BaseIconBadge.vue';
import Footer from '@/Pages/Welcome/Components/Footer.vue';
import Navbar from '@/Pages/Welcome/Components/Navbar.vue';

defineProps({
    program: { type: Object, required: true },
    canLogin: Boolean,
    canRegister: Boolean,
});
</script>

<template>
    <Head :title="`${program.nama} - UPY Language Test`" />

    <div class="flex min-h-screen flex-col bg-surface">
        <Navbar :can-login="canLogin" :can-register="canRegister" anchor-base="/" />

        <main class="w-full flex-1 py-8 md:py-12">
            <div class="mx-auto w-full max-w-[1600px] px-4 md:px-12 xl:px-20">
                <nav class="mb-6 flex flex-wrap items-center gap-2 text-label-md text-text-muted" aria-label="Breadcrumb">
                    <Link href="/" class="transition-colors hover:text-primary">Beranda</Link>
                    <IconChevronRight :size="14" />
                    <span>Program Tes</span>
                    <IconChevronRight :size="14" />
                    <span class="text-text-heading">{{ program.nama }}</span>
                </nav>

                <section class="rounded-2xl border border-outline-variant/30 bg-surface-white p-6 shadow-standard md:p-10">
                    <div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">
                        <div class="flex min-w-0 gap-5">
                            <BaseIconBadge :size="64" class="hidden shrink-0 sm:inline-flex">
                                <IconFileDescription :size="30" stroke="1.5" />
                            </BaseIconBadge>

                            <div class="min-w-0">
                                <p class="text-label-md font-semibold uppercase tracking-wide text-primary">
                                    Program Tes
                                </p>
                                <h1 class="mt-2 text-headline-lg font-bold text-text-heading">
                                    {{ program.nama }}
                                </h1>
                                <p
                                    v-if="program.deskripsi"
                                    class="mt-4 max-w-2xl text-body-md leading-relaxed text-text-muted"
                                >
                                    {{ program.deskripsi }}
                                </p>

                                <div class="mt-5 flex flex-wrap gap-2">
                                    <BaseBadge variant="pastel-blue">
                                        <IconLayoutList :size="14" />
                                        {{ program.jumlah_section }} Section
                                    </BaseBadge>
                                    <BaseBadge variant="neutral">
                                        <IconClock :size="14" />
                                        {{ program.total_durasi_menit }} menit
                                    </BaseBadge>
                                </div>
                            </div>
                        </div>

                        <BaseButton v-if="canLogin" :href="route('login')" class="shrink-0 self-start">
                            Daftar
                            <IconArrowRight :size="18" />
                        </BaseButton>
                    </div>
                </section>

                <section class="mt-10" aria-labelledby="section-yang-diuji">
                    <div class="mb-6">
                        <h2 id="section-yang-diuji" class="text-headline-md font-bold text-text-heading">
                            Section yang Diuji
                        </h2>
                        <p class="mt-1 text-body-md text-text-muted">
                            Rincian bagian tes dan durasi pengerjaan.
                        </p>
                    </div>

                    <div v-if="program.sections.length" class="grid gap-card-gap md:grid-cols-2">
                        <article
                            v-for="(section, index) in program.sections"
                            :key="section.id"
                            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-6 shadow-standard"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-icon-container text-label-md font-semibold text-icon-pastel">
                                        {{ index + 1 }}
                                    </span>
                                    <h3 class="text-title-lg font-semibold text-text-heading">
                                        {{ section.nama }}
                                    </h3>
                                </div>
                                <BaseBadge variant="neutral">
                                    <IconClock :size="14" />
                                    {{ section.durasi_menit }} menit
                                </BaseBadge>
                            </div>

                            <p v-if="section.deskripsi" class="mt-4 text-body-md leading-relaxed text-text-muted">
                                {{ section.deskripsi }}
                            </p>
                        </article>
                    </div>

                    <div v-else class="rounded-2xl border border-outline-variant/30 bg-surface-white p-6 text-body-md text-text-muted shadow-standard">
                        Rincian section untuk program ini belum tersedia.
                    </div>
                </section>

                <section class="mt-10 flex flex-col gap-5 rounded-2xl border border-outline-variant/30 bg-surface-white p-6 shadow-standard md:flex-row md:items-center md:justify-between md:p-8">
                    <div>
                        <h2 class="text-title-lg font-bold text-text-heading">
                            Siap mengikuti {{ program.nama }}?
                        </h2>
                        <p class="mt-1 text-body-md text-text-muted">
                            Daftar atau masuk untuk melanjutkan pendaftaran ujian.
                        </p>
                    </div>

                    <BaseButton v-if="canLogin" :href="route('login')" class="shrink-0 self-start md:self-center">
                        Daftar
                        <IconArrowRight :size="18" />
                    </BaseButton>
                </section>
            </div>
        </main>

        <Footer />
    </div>
</template>
