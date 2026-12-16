<script setup>
import { Link } from '@inertiajs/vue3';
import { IconHistory } from '@tabler/icons-vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

defineProps({
    aktivitas: { type: Array, default: () => [] },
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
    <BaseCard padding="p-4 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="flex min-w-0 items-center gap-2">
                <IconHistory :size="20" class="shrink-0 text-secondary" />
                <h2 class="text-base font-semibold leading-snug text-text-heading sm:text-title-lg">Aktivitas Terbaru</h2>
            </div>
            <Link :href="route('admin.catatan-aktivitas.daftar')" class="shrink-0 text-label-md font-semibold text-secondary hover:underline">
                Lihat semua
            </Link>
        </div>

        <div v-if="aktivitas.length" class="divide-y divide-outline-variant/20">
            <div v-for="log in aktivitas" :key="log.id" class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                <div class="min-w-0">
                    <p class="break-words whitespace-normal text-body-md text-text-heading">
                        <span class="font-semibold">{{ log.causer }}</span>
                        <span class="text-text-muted"> · {{ log.description }}</span>
                    </p>
                    <p class="mt-1 text-label-md text-text-muted">{{ formatDateTime(log.created_at) }}</p>
                </div>
            </div>
        </div>

        <p v-else class="py-6 text-center text-body-md text-text-muted">
            Belum ada aktivitas tercatat.
        </p>
    </BaseCard>
</template>
