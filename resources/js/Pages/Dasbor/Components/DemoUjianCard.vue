<script setup>
import { IconPlayerPlay } from '@tabler/icons-vue';

defineProps({
    ujian: { type: Array, default: () => [] },
});
</script>

<template>
    <BaseCard v-if="ujian.length" padding="p-4">
        <div class="flex items-start gap-3">
            <BaseIconBadge :size="36">
                <IconPlayerPlay :size="18" />
            </BaseIconBadge>
            <div class="min-w-0">
                <h2 class="text-title-lg font-semibold text-text-heading">Demo Ujian</h2>
                <p class="mt-1 text-body-md text-text-muted">
                    Pratinjau tampilan ujian dengan layout, waktu section, dan waktu total yang sama. Tidak membuat sesi atau menyimpan jawaban.
                </p>
            </div>
        </div>

        <div class="mt-3 grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="item in ujian"
                :key="item.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-surface-container-low px-3 py-2.5"
            >
                <div class="min-w-0">
                    <p class="truncate text-label-md font-semibold text-text-heading">{{ item.judul }}</p>
                    <p class="text-label-md text-text-muted">
                        {{ item.program_tes?.nama || '-' }} · {{ item.total_soal ?? 0 }} soal
                    </p>
                </div>
                <BaseButton
                    :href="route('ujian.demo.mulai', item.id)"
                    size="sm"
                    variant="secondary"
                >
                    <IconPlayerPlay :size="14" />
                    Buka Demo
                </BaseButton>
            </div>
        </div>
    </BaseCard>
</template>
