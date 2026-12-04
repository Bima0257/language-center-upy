<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import Pagination from '@/Components/Shared/Pagination.vue';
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
        <div v-if="daftarSertifikat.length === 0" class="text-center py-16">
            <IconCertificate class="mx-auto text-text-muted mb-4" :size="48" stroke="1.5" />
            <p class="text-text-muted text-body-md">Belum ada sertifikat yang diterbitkan untuk akun Anda.</p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <BaseCard v-for="cert in daftarSertifikat" :key="cert.id">
                <div class="flex items-start gap-4">
                    <BaseIconBadge :size="48">
                        <IconCheck :size="22" />
                    </BaseIconBadge>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-bold text-text-heading text-title-lg">
                                {{ cert.judul_ujian || 'Ujian' }}
                            </h3>
                            <BaseBadge :variant="statusSertifikat(cert).variant">
                                {{ statusSertifikat(cert).label }}
                            </BaseBadge>
                        </div>
                        <p class="text-label-md text-text-muted mt-1">
                            No. {{ cert.nomor_sertifikat }}
                        </p>
                        <div class="flex items-center gap-4 mt-2 text-label-md text-text-muted">
                            <span>Terbit: {{ formatDate(cert.diterbitkan_pada) }}</span>
                            <span v-if="cert.berlaku_hingga">Berlaku hingga: {{ formatDate(cert.berlaku_hingga) }}</span>
                        </div>
                        <p
                            v-if="cert.status_tampilan === 'dicabut' || cert.status === 'dicabut'"
                            class="mt-2 rounded-xl bg-error-container/40 px-3 py-2 text-label-md text-on-error-container"
                        >
                            Sertifikat dicabut{{ cert.alasan_pencabutan ? `: ${cert.alasan_pencabutan}` : '.' }}
                        </p>
                        <p
                            v-else-if="cert.status_tampilan === 'kedaluwarsa' || cert.aktif === false"
                            class="mt-2 rounded-xl bg-warning-container/40 px-3 py-2 text-label-md text-on-warning-container"
                        >
                            Masa berlaku sertifikat ini sudah berakhir.
                        </p>
                        <div v-if="bolehCetak(cert) && cert.skor_total !== null" class="mt-2">
                            <span class="inline-flex items-center gap-1.5 bg-success-container text-on-success-container px-3 py-1 rounded-full text-label-md font-medium">
                                Skor: {{ cert.skor_total }}/{{ cert.skor_total_maksimum ?? '-' }}
                            </span>
                        </div>
                        <Link
                            :href="route('ujian.sertifikat.detail', cert.id)"
                            class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-accent px-3.5 py-2 text-xs font-semibold text-on-accent transition-colors hover:bg-accent/90"
                        >
                            <IconPrinter v-if="bolehCetak(cert)" :size="14" />
                            <IconCertificate v-else :size="14" />
                            {{ bolehCetak(cert) ? 'Lihat / Cetak Sertifikat' : 'Lihat Sertifikat' }}
                        </Link>
                    </div>
                </div>
            </BaseCard>

            <div class="md:col-span-2">
                <Pagination
                    :links="sertifikat.links"
                    :total="sertifikat.total"
                    :per-page="sertifikat.per_page"
                />
            </div>
        </div>
    </TataLetakDasbor>
</template>
