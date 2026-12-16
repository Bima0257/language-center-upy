<script setup>
import { Head, router } from '@inertiajs/vue3';
import { IconCircleCheck } from '@tabler/icons-vue';
import PemindaiQrSertifikat from '@/Components/Sertifikat/PemindaiQrSertifikat.vue';

function tanganiToken(token) {
    router.visit(route('sertifikat.verifikasi', { token }));
}
</script>

<template>
    <Head title="Scan QR Sertifikat">
        <meta name="robots" content="noindex, nofollow" />
        <meta name="referrer" content="no-referrer" />
    </Head>

    <main class="min-h-screen bg-canvas px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-2xl">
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
                            Scan QR Sertifikat
                        </p>
                    </div>
                </div>
                <BaseBackButton href="/" prefer-history label="Kembali" />
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-outline-variant/40 bg-surface-white shadow-standard"
            >
                <div class="border-b border-outline-variant/40 px-6 py-5">
                    <h1 class="text-headline-md font-bold text-text-heading">
                        Scan QR Sertifikat
                    </h1>
                    <p class="mt-1 text-body-md text-text-muted">
                        Arahkan kamera ke QR code pada sertifikat untuk memeriksa
                        keaslian dan masa berlakunya.
                    </p>
                </div>

                <div class="px-6 py-5">
                    <PemindaiQrSertifikat
                        :bisa-cek-manual="false"
                        @terdeteksi="tanganiToken"
                    />
                </div>
            </div>

            <p class="mt-4 text-center text-xs leading-relaxed text-text-muted">
                <IconCircleCheck :size="14" class="mr-1 inline" />
                Hasil pemindaian akan ditampilkan pada halaman verifikasi resmi
                sertifikat.
            </p>
        </div>
    </main>
</template>
