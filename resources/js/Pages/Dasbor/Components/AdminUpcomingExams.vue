<script setup>
import { Link } from '@inertiajs/vue3';
import { IconCalendarEvent } from '@tabler/icons-vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import { formatTanggalWib } from '@/utils/tanggal';

defineProps({
    jadwal: { type: Array, default: () => [] },
    canDetailPeriode: { type: Boolean, default: true },
    canDaftarPeriode: { type: Boolean, default: true },
});

function formatDate(value) {
    return formatTanggalWib(value, { month: 'short' });
}

function formatTime(value) {
    return value ? String(value).substring(0, 5) : '-';
}
</script>

<template>
    <BaseCard>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="flex min-w-0 items-center gap-2">
                <IconCalendarEvent :size="20" class="shrink-0 text-secondary" />
                <h2 class="text-base font-semibold leading-snug text-text-heading sm:text-title-lg">Jadwal Ujian Terdekat</h2>
            </div>
            <Link
                v-if="canDaftarPeriode"
                :href="route('admin.periode-ujian.daftar')"
                class="shrink-0 text-label-md font-semibold text-secondary hover:underline"
            >
                Lihat semua jadwal
            </Link>
        </div>

        <div v-if="jadwal.length" class="space-y-3">
            <component
                :is="canDetailPeriode ? Link : 'div'"
                v-for="slot in jadwal"
                :key="slot.id"
                :href="canDetailPeriode ? route('admin.periode-ujian.detail', slot.periode_ujian_id) : undefined"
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
            </component>
        </div>

        <p v-else class="py-6 text-center text-body-md text-text-muted">
            Belum ada jadwal ujian mendatang.
        </p>
    </BaseCard>
</template>
