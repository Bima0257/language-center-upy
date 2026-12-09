<script setup>
import { computed } from 'vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import LineChart from '@/Components/Charts/LineChart.vue';

const props = defineProps({
    trenKelulusan: {
        type: Object,
        default: () => ({
            labels: [],
            lulus: [],
            persentase: [],
        }),
    },
});

const adaTren = computed(() => (props.trenKelulusan.persentase || []).some((value) => value !== null));
</script>

<template>
    <BaseCard>
        <LineChart
            v-if="adaTren"
            :labels="trenKelulusan.labels"
            :data="trenKelulusan.persentase"
            title="Tingkat Kelulusan per Periode Ujian"
            color-token="--color-success"
        />
        <div v-else class="flex h-64 items-center justify-center px-6 text-center text-label-md text-text-muted">
            Belum ada data kelulusan pada periode ini.
        </div>
    </BaseCard>
</template>
