<script setup>
import { computed } from 'vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

const props = defineProps({
    sesiUjian: { type: Object, required: true },
});

const skorSection = computed(() => {
    const hasil = props.sesiUjian.hasil_penilaian || [];

    if (hasil.length > 0) {
        return hasil.map((item) => ({
            label: item.section?.nama || 'Section',
            value: item.skor_skala ?? '-',
        }));
    }

    return [
        { label: 'Membaca', value: props.sesiUjian.skor_membaca ?? '-' },
        { label: 'Mendengar', value: props.sesiUjian.skor_menyimak ?? '-' },
        { label: 'Berbicara', value: props.sesiUjian.skor_berbicara ?? '-' },
        { label: 'Menulis', value: props.sesiUjian.skor_menulis ?? '-' },
    ];
});
</script>

<template>
    <BaseCard padding="p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-label-md font-semibold uppercase tracking-wider text-text-muted">
                Ringkasan Skor
            </h2>
            <p class="text-label-md text-text-muted">
                Total
                <strong class="ml-1 text-title-lg font-bold text-text-heading">
                    {{ sesiUjian.skor_total ?? '-' }}/{{ sesiUjian.skor_total_maksimum ?? '-' }}
                </strong>
            </p>
        </div>

        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <div
                v-for="skor in skorSection"
                :key="skor.label"
                class="rounded-xl bg-surface-container-low px-3 py-2"
            >
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                    {{ skor.label }}
                </p>
                <p class="mt-0.5 text-title-lg font-bold text-text-heading">
                    {{ skor.value }}
                </p>
            </div>
        </div>

        <p v-if="sesiUjian.tingkat_cefr" class="mt-2 text-label-md text-text-muted">
            {{ sesiUjian.tingkat_cefr }} — {{ sesiUjian.label_tingkat }}
            ({{ sesiUjian.lulus ? 'Lulus' : 'Tidak Lulus' }})
        </p>
    </BaseCard>
</template>
