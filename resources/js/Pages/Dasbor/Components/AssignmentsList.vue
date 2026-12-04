<script setup>
import { Link } from '@inertiajs/vue3';
import { IconCalendarEvent } from '@tabler/icons-vue';
import BaseCompactCard from '@/Components/Base/BaseCompactCard.vue';
import {
    statusPendaftaranLabel,
    statusPendaftaranVariant,
} from '@/constants/statusPendaftaran';

defineProps({
    ujianMendatang: { type: Array, default: () => [] },
});

function formatDate(value) {
    if (!value) return '-';

    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function formatTime(value) {
    return value ? value.substring(0, 5) : '-';
}
</script>

<template>
    <div>
        <div class="mb-6 flex items-center justify-between">
            <h3 class="text-headline-md font-bold text-text-heading">Ujian Mendatang</h3>
            <Link
                :href="route('ujian.pendaftaran.daftar')"
                class="text-label-md font-semibold text-primary hover:underline"
            >
                Lihat Semua
            </Link>
        </div>

        <div v-if="ujianMendatang.length" class="space-y-3">
            <BaseCompactCard
                v-for="item in ujianMendatang"
                :key="item.id"
                :icon="IconCalendarEvent"
                :title="item.judul || '-'"
                :subtitle="item.program_tes || '-'"
                :status-label="statusPendaftaranLabel(item.status)"
                :status-variant="statusPendaftaranVariant(item.status)"
                :meta-items="[
                    {
                        icon: IconCalendarEvent,
                        label: `${formatDate(item.tanggal)} · ${formatTime(item.waktu_mulai)}–${formatTime(item.waktu_selesai)}`,
                    },
                ]"
                :href="route('ujian.pendaftaran.daftar')"
                :elevated="false"
            />
        </div>

        <div
            v-else
            class="rounded-2xl border border-dashed border-outline-variant/60 bg-surface-white p-6 text-center"
        >
            <IconCalendarEvent class="mx-auto mb-2 text-text-muted" :size="28" stroke="1.5" />
            <p class="text-body-md text-text-muted">Belum ada jadwal ujian resmi mendatang.</p>
            <Link
                :href="route('ujian.pendaftaran.daftar')"
                class="mt-2 inline-block text-label-md font-semibold text-primary hover:underline"
            >
                Lihat pendaftaran ujian
            </Link>
        </div>
    </div>
</template>
