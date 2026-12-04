<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconCertificate,
    IconChartBar,
    IconClock,
    IconEyeCheck,
    IconUsers,
} from '@tabler/icons-vue';

const props = defineProps({
    ringkasanKelulusan: {
        type: Object,
        default: () => ({
            total: 0,
            peserta: 0,
            lulus: 0,
            tidak_lulus: 0,
            persentase: null,
        }),
    },
    jumlahSesiAktif: { type: Number, default: 0 },
    jumlahSesiDitandai: { type: Number, default: 0 },
    jumlahPendaftaranPending: { type: Number, default: 0 },
    jumlahSertifikatBulanIni: { type: Number, default: 0 },
    resultsHref: { type: String, default: null },
    pendingHref: { type: String, default: null },
    activeHref: { type: String, default: null },
    flaggedHref: { type: String, default: null },
    certificatesHref: { type: String, default: null },
});

const nilaiKelulusan = computed(() => (
    props.ringkasanKelulusan.persentase === null || props.ringkasanKelulusan.persentase === undefined
        ? '—'
        : `${props.ringkasanKelulusan.persentase}%`
));

const kelasKelulusan = computed(() => {
    const persentase = props.ringkasanKelulusan.persentase;

    if (persentase === null || persentase === undefined) return 'text-text-heading';
    if (persentase >= 70) return 'text-success';
    if (persentase >= 50) return 'text-warning';

    return 'text-error-red';
});

const subteksPeserta = computed(() => (
    props.ringkasanKelulusan.total > 0
        ? `${props.ringkasanKelulusan.total} sesi dinilai`
        : 'Belum ada hasil ujian'
));

const subteksKelulusan = computed(() => (
    props.ringkasanKelulusan.total > 0
        ? `${props.ringkasanKelulusan.lulus} lulus dari ${props.ringkasanKelulusan.total} sesi`
        : 'Belum ada hasil ujian'
));
</script>

<template>
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-6">
        <Link :href="resultsHref" class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]">
            <IconUsers class="mx-auto mb-1 text-secondary" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-text-heading">{{ ringkasanKelulusan.peserta }}</p>
            <p class="text-label-md text-text-muted">Peserta Ujian</p>
            <p class="mt-1 text-[11px] text-text-muted">{{ subteksPeserta }}</p>
        </Link>

        <Link :href="resultsHref" class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]">
            <IconChartBar class="mx-auto mb-1 text-secondary" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold" :class="kelasKelulusan">{{ nilaiKelulusan }}</p>
            <p class="text-label-md text-text-muted">Tingkat Kelulusan</p>
            <p class="mt-1 text-[11px] text-text-muted">
                {{ subteksKelulusan }}
            </p>
        </Link>

        <Link :href="activeHref" class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]">
            <IconEyeCheck class="mx-auto mb-1 text-secondary" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-text-heading">{{ jumlahSesiAktif }}</p>
            <p class="text-label-md text-text-muted">Sesi Aktif</p>
            <p class="mt-1 text-[11px] text-text-muted">sedang berjalan</p>
        </Link>

        <Link :href="flaggedHref" class="rounded-2xl border border-error-red/20 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-error-red active:scale-[0.99]">
            <IconAlertTriangle class="mx-auto mb-1 text-error-red" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-error-red">{{ jumlahSesiDitandai }}</p>
            <p class="text-label-md text-text-muted">Perlu Tinjauan</p>
            <p class="mt-1 text-[11px] text-text-muted">sesi ditandai</p>
        </Link>

        <Link :href="pendingHref" class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]">
            <IconClock class="mx-auto mb-1 text-info" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-text-heading">{{ jumlahPendaftaranPending }}</p>
            <p class="text-label-md text-text-muted">Pendaftaran Pending</p>
            <p class="mt-1 text-[11px] text-text-muted">menunggu persetujuan</p>
        </Link>

        <Link :href="certificatesHref" class="rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99]">
            <IconCertificate class="mx-auto mb-1 text-secondary" :size="26" stroke="1.5" />
            <p class="text-headline-md font-bold text-text-heading">{{ jumlahSertifikatBulanIni }}</p>
            <p class="text-label-md text-text-muted">Sertifikat Bulan Ini</p>
            <p class="mt-1 text-[11px] text-text-muted">sudah diterbitkan</p>
        </Link>
    </div>
</template>
