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
    canPending: { type: Boolean, default: true },
    canFlagged: { type: Boolean, default: true },
    canActive: { type: Boolean, default: true },
    canCertificates: { type: Boolean, default: true },
});
</script>

<template>
    <div class="mb-6 grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-4">
        <Link
            v-if="canPending"
            :href="pendingHref"
            class="min-w-0 rounded-2xl border border-outline-variant/30 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99] sm:p-5"
        >
            <IconClock class="mx-auto mb-1 text-info" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-text-heading sm:text-headline-md">{{ jumlahPendaftaranPending }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Pendaftaran Pending</p>
        </Link>

        <Link
            v-if="canFlagged"
            :href="flaggedHref"
            class="min-w-0 rounded-2xl border border-error-red/20 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-error-red active:scale-[0.99] sm:p-5"
        >
            <IconAlertTriangle class="mx-auto mb-1 text-error-red" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-error-red sm:text-headline-md">{{ jumlahSesiDitandai }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Perlu Tinjauan</p>
        </Link>

        <Link
            v-if="canActive"
            :href="activeHref"
            class="min-w-0 rounded-2xl border border-outline-variant/30 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99] sm:p-5"
        >
            <IconEyeCheck class="mx-auto mb-1 text-secondary" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-text-heading sm:text-headline-md">{{ jumlahSesiAktif }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Sesi Aktif</p>
        </Link>

        <Link
            v-if="canCertificates"
            :href="certificatesHref"
            class="min-w-0 rounded-2xl border border-outline-variant/30 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99] sm:p-5"
        >
            <IconCertificate class="mx-auto mb-1 text-secondary" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-text-heading sm:text-headline-md">{{ jumlahSertifikatBulanIni }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Sertifikat Bulan Ini</p>
        </Link>
    </div>
</template>
