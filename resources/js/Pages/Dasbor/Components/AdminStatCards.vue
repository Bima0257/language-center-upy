<script setup>
import { Link } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconCertificate,
    IconClock,
    IconEyeCheck,
} from '@tabler/icons-vue';

defineProps({
    jumlahSesiAktif: { type: Number, default: 0 },
    jumlahSesiDitandai: { type: Number, default: 0 },
    jumlahPendaftaranPending: { type: Number, default: 0 },
    jumlahSertifikatBulanIni: { type: Number, default: 0 },
    pendingHref: { type: String, default: null },
    activeHref: { type: String, default: null },
    flaggedHref: { type: String, default: null },
    certificatesHref: { type: String, default: null },
});
</script>

<template>
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Link
            :href="pendingHref"
            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]"
        >
            <IconClock class="mx-auto mb-1 text-info" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-text-heading">{{ jumlahPendaftaranPending }}</p>
            <p class="text-label-md text-text-muted">Pendaftaran Pending</p>
        </Link>

        <Link
            :href="flaggedHref"
            class="rounded-2xl border border-error-red/20 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-error-red active:scale-[0.99]"
        >
            <IconAlertTriangle class="mx-auto mb-1 text-error-red" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-error-red">{{ jumlahSesiDitandai }}</p>
            <p class="text-label-md text-text-muted">Perlu Tinjauan</p>
        </Link>

        <Link
            :href="activeHref"
            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]"
        >
            <IconEyeCheck class="mx-auto mb-1 text-secondary" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-text-heading">{{ jumlahSesiAktif }}</p>
            <p class="text-label-md text-text-muted">Sesi Aktif</p>
        </Link>

        <Link
            :href="certificatesHref"
            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]"
        >
            <IconCertificate class="mx-auto mb-1 text-secondary" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-text-heading">{{ jumlahSertifikatBulanIni }}</p>
            <p class="text-label-md text-text-muted">Sertifikat Bulan Ini</p>
        </Link>
    </div>
</template>
