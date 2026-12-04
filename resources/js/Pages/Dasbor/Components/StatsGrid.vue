<script setup>
import { computed } from 'vue';
import StatsCard from '@/Pages/Dasbor/Components/StatsCard.vue';

const props = defineProps({
    statistik: { type: Object, default: () => ({}) },
});

const stats = computed(() => [
    {
        value: props.statistik.tryoutSelesai ?? 0,
        label: 'Tryout Selesai',
    },
    {
        value: props.statistik.ujianResmiSelesai ?? 0,
        label: 'Ujian Resmi Selesai',
    },
    {
        value: props.statistik.rataRataSkor ?? '-',
        label: 'Rata-rata Skor',
    },
    {
        value: props.statistik.jumlahSertifikat ?? 0,
        label: 'Sertifikat',
    },
]);
</script>

<template>
    <div>
        <h3 class="text-headline-md font-bold text-text-heading mb-6">Statistik</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <StatsCard v-for="stat in stats" :key="stat.label" :value="stat.value" :label="stat.label" />
        </div>
    </div>
</template>
