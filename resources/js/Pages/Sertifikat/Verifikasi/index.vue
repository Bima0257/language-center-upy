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

    <main class="min-h-screen bg-canvas px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-3xl">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <img
                        src="/assets/image/brand/logo-upy.png"
                        alt="UPY Language Center"
                        class="h-12 w-12 rounded-lg object-contain"
                    />
                    <div class="min-w-0">
                        <p class="text-title-lg font-bold text-text-heading">
                            UPY Language Center
                        </p>
                        <p class="text-label-md text-text-muted">
                            Verifikasi Sertifikat
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-outline-variant/40 bg-surface-white shadow-standard"
            >
                <div class="border-b border-outline-variant/40 px-6 py-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p
                                class="text-label-md font-semibold uppercase tracking-wider text-text-muted"
                            >
                                Hasil Verifikasi
                            </p>
                            <h1 class="mt-1 text-headline-md font-bold text-text-heading">
                                Sertifikat {{ statusLabel }}
                            </h1>
                            <p class="mt-1 text-body-md text-text-muted">
                                Nomor {{ sertifikat.nomor_sertifikat }}
                            </p>
                        </div>
                        <BaseBadge :variant="aktif ? 'success' : 'danger'">
                            {{ statusLabel }}
                        </BaseBadge>
                    </div>
                </div>

                <div class="space-y-5 px-6 py-5">
                    <div
                        class="flex items-start gap-3 rounded-2xl px-4 py-3"
                        :class="
                            aktif
                                ? 'bg-success-container text-on-success-container'
                                : 'bg-error-container text-on-error-container'
                        "
                    >
                        <IconCircleCheck v-if="aktif" :size="20" class="mt-0.5 shrink-0" />
                        <IconCircleX v-else :size="20" class="mt-0.5 shrink-0" />
                        <div>
                            <p class="text-sm font-semibold">
                                <template v-if="dicabut">Sertifikat telah dicabut</template>
                                <template v-else>{{ aktif ? "Sertifikat masih berlaku" : "Sertifikat sudah kedaluwarsa" }}</template>
                            </p>
                            <p class="text-xs leading-snug">
                                <template v-if="dicabut">
                                    {{ sertifikat.alasan_pencabutan || 'Sertifikat tidak lagi berlaku.' }}
                                </template>
                                <template v-else>
                                    Berlaku hingga {{ sertifikat.berlaku_hingga }}.
                                </template>
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-label-md text-text-muted">Nama Peserta</p>
                            <p class="mt-0.5 font-semibold text-text-heading">
                                {{ sertifikat.nama }}
                            </p>
                        </div>
                        <div v-if="sertifikat.nomor_identitas">
                            <p class="text-label-md text-text-muted">Nomor Identitas</p>
                            <p class="mt-0.5 font-semibold text-text-heading">
                                {{ sertifikat.nomor_identitas }}
                            </p>
                        </div>
                        <div>
                            <p class="text-label-md text-text-muted">Ujian</p>
                            <p class="mt-0.5 font-semibold text-text-heading">
                                {{ sertifikat.ujian }}
                            </p>
                        </div>
                        <div v-if="sertifikat.program_tes">
                            <p class="text-label-md text-text-muted">Program Tes</p>
                            <p class="mt-0.5 font-semibold text-text-heading">
                                {{ sertifikat.program_tes }}
                            </p>
                        </div>
                        <div>
                            <p class="text-label-md text-text-muted">Tanggal Terbit</p>
                            <p class="mt-0.5 font-semibold text-text-heading">
                                {{ sertifikat.tanggal_terbit }}
                            </p>
                        </div>
                        <div>
                            <p class="text-label-md text-text-muted">Berlaku Hingga</p>
                            <p class="mt-0.5 font-semibold text-text-heading">
                                {{ sertifikat.berlaku_hingga }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-4">
                        <p class="mb-3 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                            Hasil Ujian
                        </p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <p class="text-label-md text-text-muted">Listening</p>
                                <p class="font-semibold text-text-heading">
                                    {{ sertifikat.skor_menyimak ?? "-" }}
                                </p>
                            </div>
                            <div>
                                <p class="text-label-md text-text-muted">Reading</p>
                                <p class="font-semibold text-text-heading">
                                    {{ sertifikat.skor_membaca ?? "-" }}
                                </p>
                            </div>
                            <div>
                                <p class="text-label-md text-text-muted">Total</p>
                                <p class="font-semibold text-text-heading">
                                    {{ sertifikat.skor_total ?? "-" }}/{{ sertifikat.skor_total_maksimum ?? "-" }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-label-md text-text-muted">
                            <span>CEFR: <strong class="text-text-heading">{{ sertifikat.tingkat_cefr || "-" }}</strong></span>
                            <span v-if="sertifikat.label_tingkat">· {{ sertifikat.label_tingkat }}</span>
                        </div>
                    </div>

                    <p class="text-xs leading-relaxed text-text-muted">
                        Halaman ini merupakan verifikasi resmi sertifikat yang diterbitkan oleh
                        Language Center Universitas PGRI Yogyakarta. Status berlaku mengikuti
                        tanggal kedaluwarsa sertifikat.
                    </p>
                </div>
            </div>
        </div>
    </main>
</template>
