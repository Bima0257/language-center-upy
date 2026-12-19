<script setup>
import { Head } from "@inertiajs/vue3";
import { computed } from "vue";
import { IconCircleCheck, IconCircleX } from "@tabler/icons-vue";
import BaseBadge from "@/Components/Base/BaseBadge.vue";

const props = defineProps({
    sertifikat: { type: Object, required: true },
});

const aktif = computed(() => Boolean(props.sertifikat.aktif));
const dicabut = computed(() => props.sertifikat.status === 'dicabut');
const statusLabel = computed(() => {
    if (dicabut.value) return 'Dicabut';
    return aktif.value ? 'Valid' : 'Kedaluwarsa';
});
</script>

<template>
    <Head title="Verifikasi Sertifikat">
        <meta name="robots" content="noindex, nofollow" />
        <meta name="referrer" content="no-referrer" />
    </Head>

    <main class="min-h-screen bg-canvas px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="mx-auto w-full max-w-3xl">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 sm:mb-6">
                <div class="flex min-w-0 items-center gap-3">
                    <img
                        src="/assets/image/brand/logo-upy.png"
                        alt="UPY Language Center"
                        class="h-10 w-10 shrink-0 rounded-lg object-contain sm:h-12 sm:w-12"
                    />
                    <div class="min-w-0">
                        <p class="break-words text-base font-bold leading-tight text-text-heading sm:text-title-lg">
                            UPY Language Center
                        </p>
                        <p class="text-xs text-text-muted sm:text-label-md">
                            Verifikasi Sertifikat
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-outline-variant/40 bg-surface-white shadow-standard"
            >
                <div class="border-b border-outline-variant/40 px-4 py-4 sm:px-6 sm:py-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p
                                class="text-xs font-semibold uppercase tracking-wider text-text-muted sm:text-label-md"
                            >
                                Hasil Verifikasi
                            </p>
                            <h1 class="mt-1 break-words text-xl font-bold leading-snug text-text-heading sm:text-headline-md">
                                Sertifikat {{ statusLabel }}
                            </h1>
                            <p class="mt-1 break-words text-sm leading-relaxed text-text-muted [overflow-wrap:anywhere] sm:text-body-md">
                                Nomor {{ sertifikat.nomor_sertifikat }}
                            </p>
                        </div>
                        <BaseBadge
                            :variant="aktif ? 'success' : 'danger'"
                            class="self-start shrink-0"
                        >
                            {{ statusLabel }}
                        </BaseBadge>
                    </div>
                </div>

                <div class="space-y-4 px-4 py-4 sm:space-y-5 sm:px-6 sm:py-5">
                    <div
                        class="flex items-start gap-2.5 rounded-2xl px-3 py-3 sm:gap-3 sm:px-4"
                        :class="
                            aktif
                                ? 'bg-success-container text-on-success-container'
                                : 'bg-error-container text-on-error-container'
                        "
                    >
                        <IconCircleCheck v-if="aktif" :size="20" class="mt-0.5 shrink-0" />
                        <IconCircleX v-else :size="20" class="mt-0.5 shrink-0" />
                        <div class="min-w-0">
                            <p class="break-words text-sm font-semibold leading-snug">
                                <template v-if="dicabut">Sertifikat telah dicabut</template>
                                <template v-else>{{ aktif ? "Sertifikat masih berlaku" : "Sertifikat sudah kedaluwarsa" }}</template>
                            </p>
                            <p class="mt-0.5 break-words text-xs leading-relaxed [overflow-wrap:anywhere]">
                                <template v-if="dicabut">
                                    {{ sertifikat.alasan_pencabutan || 'Sertifikat tidak lagi berlaku.' }}
                                </template>
                                <template v-else>
                                    Berlaku hingga {{ sertifikat.berlaku_hingga }}.
                                </template>
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 sm:gap-4">
                        <div class="min-w-0">
                            <p class="text-xs text-text-muted sm:text-label-md">Nama Peserta</p>
                            <p class="mt-0.5 break-words text-sm font-semibold leading-snug text-text-heading [overflow-wrap:anywhere] sm:text-body-md">
                                {{ sertifikat.nama }}
                            </p>
                        </div>
                        <div v-if="sertifikat.nomor_identitas" class="min-w-0">
                            <p class="text-xs text-text-muted sm:text-label-md">Nomor Identitas</p>
                            <p class="mt-0.5 break-words text-sm font-semibold text-text-heading [overflow-wrap:anywhere] sm:text-body-md">
                                {{ sertifikat.nomor_identitas }}
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs text-text-muted sm:text-label-md">Ujian</p>
                            <p class="mt-0.5 break-words text-sm font-semibold leading-snug text-text-heading [overflow-wrap:anywhere] sm:text-body-md">
                                {{ sertifikat.ujian }}
                            </p>
                        </div>
                        <div v-if="sertifikat.program_tes" class="min-w-0">
                            <p class="text-xs text-text-muted sm:text-label-md">Program Tes</p>
                            <p class="mt-0.5 break-words text-sm font-semibold leading-snug text-text-heading [overflow-wrap:anywhere] sm:text-body-md">
                                {{ sertifikat.program_tes }}
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs text-text-muted sm:text-label-md">Tanggal Terbit</p>
                            <p class="mt-0.5 break-words text-sm font-semibold text-text-heading sm:text-body-md">
                                {{ sertifikat.tanggal_terbit }}
                            </p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs text-text-muted sm:text-label-md">Berlaku Hingga</p>
                            <p class="mt-0.5 break-words text-sm font-semibold text-text-heading sm:text-body-md">
                                {{ sertifikat.berlaku_hingga }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-3.5 sm:p-4">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-text-muted sm:text-label-md">
                            Hasil Ujian
                        </p>
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3">
                            <div class="min-w-0 rounded-xl bg-surface-white p-3 sm:bg-transparent sm:p-0">
                                <p class="text-xs text-text-muted sm:text-label-md">Listening</p>
                                <p class="mt-0.5 break-words text-sm font-semibold text-text-heading sm:text-base">
                                    {{ sertifikat.skor_menyimak ?? "-" }}
                                </p>
                            </div>
                            <div class="min-w-0 rounded-xl bg-surface-white p-3 sm:bg-transparent sm:p-0">
                                <p class="text-xs text-text-muted sm:text-label-md">Reading</p>
                                <p class="mt-0.5 break-words text-sm font-semibold text-text-heading sm:text-base">
                                    {{ sertifikat.skor_membaca ?? "-" }}
                                </p>
                            </div>
                            <div class="col-span-2 min-w-0 rounded-xl bg-surface-white p-3 sm:col-span-1 sm:bg-transparent sm:p-0">
                                <p class="text-xs text-text-muted sm:text-label-md">Total</p>
                                <p class="mt-0.5 break-words text-sm font-semibold text-text-heading sm:text-base">
                                    {{ sertifikat.skor_total ?? "-" }}/{{ sertifikat.skor_total_maksimum ?? "-" }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-text-muted sm:text-label-md">
                            <span class="break-words">CEFR: <strong class="text-text-heading">{{ sertifikat.tingkat_cefr || "-" }}</strong></span>
                            <span v-if="sertifikat.label_tingkat" class="break-words">· {{ sertifikat.label_tingkat }}</span>
                        </div>
                    </div>

                    <p class="break-words text-[11px] leading-relaxed text-text-muted sm:text-xs">
                        Halaman ini merupakan verifikasi resmi sertifikat yang diterbitkan oleh
                        Language Center Universitas PGRI Yogyakarta. Status berlaku mengikuti
                        tanggal kedaluwarsa sertifikat.
                    </p>
                </div>
            </div>
        </div>
    </main>
</template>
