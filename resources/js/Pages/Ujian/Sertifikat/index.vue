<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import Pagination from '@/Components/Shared/Pagination.vue';
import EmptyState from '@/Components/Shared/EmptyState.vue';
import { IconCertificate, IconCheck, IconPrinter } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';

const props = defineProps({
    sertifikat: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0, per_page: 12 }),
    },
});

const daftarSertifikat = computed(() => props.sertifikat?.data ?? []);

function statusSertifikat(cert) {
    if (cert.status_tampilan === 'dicabut' || cert.status === 'dicabut') {
        return { label: 'Dicabut', variant: 'danger' };
    }

    if (cert.status_tampilan === 'kedaluwarsa' || cert.aktif === false) {
        return { label: 'Kedaluwarsa', variant: 'warning' };
    }

    return { label: 'Aktif', variant: 'success' };
}

function bolehCetak(cert) {
    return cert.aktif === true;
}

function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
</script>

<template>
    <Head title="Sertifikat" />
    <TataLetakDasbor title="Sertifikat" subtitle="Lihat dan cetak sertifikat hasil ujian Anda">
        <EmptyState
            v-if="daftarSertifikat.length === 0"
            :icon="IconCertificate"
            description="Belum ada sertifikat yang diterbitkan untuk akun Anda."
        />

        <div v-else class="flex flex-col gap-4">
            <BaseCard
                v-for="cert in daftarSertifikat"
                :key="cert.id"
                padding="p-4 sm:p-6"
            >
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <BaseIconBadge :size="48">
                            <IconCheck :size="22" />
                        </BaseIconBadge>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="min-w-0 break-words text-lg font-bold leading-snug text-text-heading sm:text-title-lg">
                                    {{ cert.judul_ujian || 'Ujian' }}
                                </h3>
                                <BaseBadge :variant="statusSertifikat(cert).variant" wrap>
                                    {{ statusSertifikat(cert).label }}
                                </BaseBadge>
                            </div>
                            <p class="mt-1 break-words text-label-md text-text-muted">
                                No. {{ cert.nomor_sertifikat }}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-label-md text-text-muted">
                                <span class="break-words">Terbit: {{ formatDate(cert.diterbitkan_pada) }}</span>
                                <span v-if="cert.berlaku_hingga" class="break-words">Berlaku hingga: {{ formatDate(cert.berlaku_hingga) }}</span>
                            </div>
                            <p
                                v-if="cert.status_tampilan === 'dicabut' || cert.status === 'dicabut'"
                                class="mt-2 break-words rounded-xl bg-error-container/40 px-3 py-2 text-label-md text-on-error-container"
                            >
                                Sertifikat dicabut{{ cert.alasan_pencabutan ? `: ${cert.alasan_pencabutan}` : '.' }}
                            </p>
                            <p
                                v-else-if="cert.status_tampilan === 'kedaluwarsa' || cert.aktif === false"
                                class="mt-2 break-words rounded-xl bg-warning-container/40 px-3 py-2 text-label-md text-on-warning-container"
                            >
                                Masa berlaku sertifikat ini sudah berakhir.
                            </p>
                        </div>
                    </div>

                    <div class="flex w-full flex-col items-start gap-2 sm:w-auto sm:shrink-0 sm:items-end">
                        <span
                            v-if="bolehCetak(cert) && cert.skor_total !== null"
                            class="inline-flex w-fit max-w-full items-center gap-1.5 rounded-full bg-success-container px-3 py-1 text-label-md font-medium text-on-success-container"
                        >
                            Skor: {{ cert.skor_total }}/{{ cert.skor_total_maksimum ?? '-' }}
                        </span>
                        <Link
                            :href="route('ujian.sertifikat.detail', cert.id)"
                            class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-full bg-accent px-3.5 py-2 text-center text-xs font-semibold text-on-accent transition-colors hover:bg-accent/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2 sm:min-h-0 sm:w-auto"
                        >
                            <IconPrinter v-if="bolehCetak(cert)" :size="14" />
                            <IconCertificate v-else :size="14" />
                            {{ bolehCetak(cert) ? 'Lihat / Cetak Sertifikat' : 'Lihat Sertifikat' }}
                        </Link>
                    </div>
                </div>
            </BaseCard>

            <Pagination
                :links="sertifikat.links"
                :total="sertifikat.total"
                :per-page="sertifikat.per_page"
            />
        </div>
    </TataLetakDasbor>
</template>
