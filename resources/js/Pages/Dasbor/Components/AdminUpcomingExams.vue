<script setup>
import { Link } from '@inertiajs/vue3';
import { IconCalendarEvent } from '@tabler/icons-vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

defineProps({
    jadwal: { type: Array, default: () => [] },
});

function formatDate(value) {
    if (!value) return '-';

    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function formatTime(value) {
    return value ? String(value).substring(0, 5) : '-';
}
</script>

<template>
    <BaseCard>
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <IconCalendarEvent :size="20" class="text-secondary" />
                <h2 class="text-title-lg font-semibold text-text-heading">Jadwal Ujian Terdekat</h2>
            </div>
            <Link
                :href="route('admin.periode-ujian.daftar')"
                class="shrink-0 text-label-md font-semibold text-secondary hover:underline"
            >
                Lihat semua jadwal
            </Link>
        </div>

        <div v-if="jadwal.length" class="space-y-3">
            <Link
                v-for="slot in jadwal"
                :key="slot.id"
                :href="route('admin.periode-ujian.detail', slot.periode_ujian_id)"
                class="flex items-start justify-between gap-3 rounded-xl border border-outline-variant/30 px-4 py-3 transition-colors hover:border-secondary hover:bg-surface-container-low/50"
            >
                <div class="min-w-0">
                    <p class="truncate text-body-md font-semibold text-text-heading">
                        {{ slot.ujian }}
                    </p>
                    <p class="truncate text-label-md text-text-muted">
                        {{ slot.program_tes }} · {{ slot.pendaftar }}/{{ slot.kapasitas }} pendaftar
                    </p>
                </div>
                <div class="shrink-0 text-right">
                    <p class="text-label-md font-medium text-text-body">{{ formatDate(slot.tanggal) }}</p>
                    <p class="text-label-md text-text-muted">{{ formatTime(slot.waktu_mulai) }}–{{ formatTime(slot.waktu_selesai) }}</p>
                </div>
            </Link>
        </div>

        <p v-else class="py-6 text-center text-body-md text-text-muted">
            Belum ada jadwal ujian mendatang.
        </p>
    </BaseCard>
</template>
