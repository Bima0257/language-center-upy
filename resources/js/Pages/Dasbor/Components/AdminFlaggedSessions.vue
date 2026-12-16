<script setup>
import { Link } from '@inertiajs/vue3';
import { IconAlertTriangle } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

defineProps({
    sesi: { type: Array, default: () => [] },
    canDetail: { type: Boolean, default: true },
});

function formatDateTime(value) {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <BaseCard padding="p-4 sm:p-6" class="flex h-full min-w-0 flex-col">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="flex min-w-0 items-center gap-2">
                <IconAlertTriangle :size="20" class="shrink-0 text-error-red" />
                <h2 class="text-base font-semibold leading-snug text-text-heading sm:text-title-lg">Sesi Perlu Tinjauan</h2>
            </div>
            <Link
                :href="route('pengawas.ditandai')"
                class="shrink-0 text-label-md font-semibold text-secondary hover:underline"
            >
                Lihat semua
            </Link>
        </div>

        <div v-if="sesi.length" class="app-scrollbar max-h-80 min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-y-contain pr-1">
            <component
                :is="canDetail ? Link : 'div'"
                v-for="item in sesi"
                :key="item.id"
                :href="canDetail ? route('pengawas.sesi.detail', item.id) : undefined"
                class="flex flex-col gap-2 rounded-xl border border-error-red/20 bg-error-container/10 px-3.5 py-3 transition-colors hover:border-error-red/50 sm:flex-row sm:items-start sm:justify-between sm:gap-3 sm:px-4"
            >
                <div class="min-w-0">
                    <p class="break-words text-body-md font-semibold text-text-heading">{{ item.pengguna }}</p>
                    <p class="break-words text-label-md text-text-muted">{{ item.ujian }}</p>
                    <p class="mt-1 text-label-md text-text-muted">{{ formatDateTime(item.created_at) }}</p>
                </div>
                <BaseBadge variant="danger" class="self-start">{{ item.jumlah_pelanggaran }} pelanggaran</BaseBadge>
            </component>
        </div>

        <p v-else class="flex flex-1 items-center justify-center py-6 text-center text-body-md text-text-muted">
            Tidak ada sesi yang perlu ditinjau.
        </p>
    </BaseCard>
</template>
