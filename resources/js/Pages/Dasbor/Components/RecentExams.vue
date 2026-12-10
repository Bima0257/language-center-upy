<script setup>
import { Link } from '@inertiajs/vue3';
import { IconChevronRight } from '@tabler/icons-vue';

defineProps({
    sesiTerbaru: { type: Array, default: () => [] },
});

function judulSesi(sesi) {
    return sesi.ujian?.judul || sesi.slot_ujian?.periode_ujian?.ujian?.judul || 'Ujian';
}

function hasilDibatalkan(sesi) {
    return ['ujian_ulang', 'dibatalkan'].includes(sesi.status_tinjauan);
}

function statusSesi(sesi) {
    if (sesi.status_tinjauan === 'ujian_ulang') {
        return { label: 'Ujian Ulang', class: 'text-warning' };
    }

    if (sesi.status_tinjauan === 'dibatalkan') {
        return { label: 'Dibatalkan', class: 'text-error-red' };
    }

    if (sesi.status === 'in_progress') {
        return { label: 'Sedang dikerjakan', class: 'text-warning' };
    }

    if (sesi.status === 'submitted') {
        return { label: 'Selesai', class: 'text-success' };
    }

    return { label: 'Tidak selesai', class: 'text-text-muted' };
}

function tautanSesi(sesi) {
    if (hasilDibatalkan(sesi)) {
        return null;
    }

    if (sesi.status === 'submitted') {
        return route('ujian.hasil', sesi.id);
    }

    if (sesi.status === 'in_progress') {
        return route('ujian.kerjakan', sesi.id);
    }

    return null;
}
</script>

<template>
    <BaseCard padding="p-4">
        <h2 class="mb-3 text-title-lg font-semibold text-text-heading">Ujian Terbaru</h2>

        <div v-if="sesiTerbaru?.length" class="space-y-2">
            <component
                :is="tautanSesi(sesi) ? Link : 'div'"
                v-for="sesi in sesiTerbaru"
                :key="sesi.id"
                :href="tautanSesi(sesi) || undefined"
                class="flex items-center justify-between gap-3 rounded-xl bg-surface-container-low p-3 transition-colors"
                :class="tautanSesi(sesi) ? 'hover:bg-surface-container-high' : ''"
            >
                <div class="min-w-0">
                    <p class="truncate font-medium text-text-heading">
                        {{ judulSesi(sesi) }}
                    </p>
                    <p class="text-label-md text-text-muted">
                        {{ new Date(sesi.created_at).toLocaleDateString('id-ID') }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <div class="text-right">
                        <p
                            v-if="sesi.status === 'submitted' && !hasilDibatalkan(sesi)"
                            class="text-title-lg font-bold"
                            :class="sesi.lulus ? 'text-success' : 'text-warning'"
                        >
                            {{ sesi.skor_total ?? '-' }}/{{ sesi.skor_total_maksimum ?? '-' }}
                        </p>
                        <p
                            class="text-label-md font-medium"
                            :class="statusSesi(sesi).class"
                        >
                            {{ statusSesi(sesi).label }}
                        </p>
                    </div>
                    <IconChevronRight
                        v-if="tautanSesi(sesi)"
                        :size="18"
                        class="text-text-muted"
                    />
                </div>
            </component>
        </div>

        <p
            v-else
            class="rounded-xl bg-surface-container-low p-3 text-center text-label-md text-text-muted"
        >
            Belum ada ujian yang dikerjakan.
        </p>
    </BaseCard>
</template>
