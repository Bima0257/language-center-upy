<script setup>
import { Link } from '@inertiajs/vue3';
import { IconAlertTriangle } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

defineProps({
    sesi: { type: Array, default: () => [] },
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
    <BaseCard>
        <div class="mb-4 flex items-center gap-2">
            <IconAlertTriangle :size="20" class="text-error-red" />
            <h2 class="text-title-lg font-semibold text-text-heading">Sesi Perlu Tinjauan</h2>
        </div>

        <div v-if="sesi.length" class="space-y-3">
            <Link
                v-for="item in sesi"
                :key="item.id"
                :href="route('pengawas.sesi.detail', item.id)"
                class="flex items-start justify-between gap-3 rounded-xl border border-error-red/20 bg-error-container/10 px-4 py-3 transition-colors hover:border-error-red/50"
            >
                <div class="min-w-0">
                    <p class="truncate text-body-md font-semibold text-text-heading">{{ item.pengguna }}</p>
                    <p class="truncate text-label-md text-text-muted">{{ item.ujian }}</p>
                    <p class="mt-1 text-label-md text-text-muted">{{ formatDateTime(item.created_at) }}</p>
                </div>
                <BaseBadge variant="danger">{{ item.jumlah_pelanggaran }} pelanggaran</BaseBadge>
            </Link>
        </div>

        <p v-else class="py-6 text-center text-body-md text-text-muted">
            Tidak ada sesi yang perlu ditinjau.
        </p>
    </BaseCard>
</template>
