<script setup>
import { Link } from '@inertiajs/vue3';
import {
    IconFileDescription,
    IconUsers,
} from '@tabler/icons-vue';

defineProps({
    registrationHref: { type: String, required: true },
    sessionReportHref: { type: String, required: true },
});
</script>

<template>
    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
        <Link
            :href="registrationHref"
            class="flex items-center justify-between rounded-2xl border border-outline-variant/30 bg-surface-white p-5 shadow-soft transition-all hover:border-secondary"
        >
            <div>
                <p class="text-title-lg font-semibold text-text-heading">Pendaftaran Ujian</p>
                <p class="text-body-md text-text-muted">Verifikasi bukti pembayaran peserta</p>
            </div>
            <IconUsers :size="28" stroke="1.5" class="text-text-muted" />
        </Link>
        <Link
            :href="sessionReportHref"
            class="flex items-center justify-between rounded-2xl border border-outline-variant/30 bg-surface-white p-5 shadow-soft transition-all hover:border-secondary"
        >
            <div>
                <p class="text-title-lg font-semibold text-text-heading">Laporan Integritas</p>
                <p class="text-body-md text-text-muted">Tinjau log pelanggaran ujian</p>
            </div>
            <IconFileDescription :size="28" stroke="1.5" class="text-text-muted" />
        </Link>
    </div>
</template>
