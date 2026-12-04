<script setup>
import { computed } from 'vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BarChart from '@/Components/Charts/BarChart.vue';
import DoughnutChart from '@/Components/Charts/DoughnutChart.vue';
import LineChart from '@/Components/Charts/LineChart.vue';

const props = defineProps({
    ringkasanKelulusan: {
        type: Object,
        default: () => ({
            total: 0,
            peserta: 0,
            lulus: 0,
            tidak_lulus: 0,
            persentase: null,
        }),
    },
    trenKelulusan: {
        type: Object,
        default: () => ({
            labels: [],
            lulus: [],
            persentase: [],
        }),
    },
});

const adaHasil = computed(() => Number(props.ringkasanKelulusan.total) > 0);
const adaTren = computed(() => (props.trenKelulusan.persentase || []).some((value) => value !== null));
const judulHasil = computed(() => (
    props.ringkasanKelulusan.persentase === null || props.ringkasanKelulusan.persentase === undefined
        ? 'Hasil Ujian'
        : `Hasil Ujian — ${props.ringkasanKelulusan.persentase}% Lulus`
));
</script>

<template>
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
        <BaseCard>
            <DoughnutChart
                v-if="adaHasil"
                :labels="['Lulus', 'Tidak Lulus']"
                :data="[ringkasanKelulusan.lulus, ringkasanKelulusan.tidak_lulus]"
                :title="judulHasil"
                :color-tokens="['--color-success', '--color-error-red']"
            />
            <div v-else class="flex h-64 items-center justify-center px-6 text-center text-label-md text-text-muted">
                Belum ada hasil ujian resmi pada periode ini.
            </div>
        </BaseCard>

        <BaseCard>
            <BarChart
                v-if="adaTren"
                :labels="trenKelulusan.labels"
                :data="trenKelulusan.lulus"
                title="Peserta Lulus per Bulan"
                color-token="--color-success"
            />
            <div v-else class="flex h-64 items-center justify-center px-6 text-center text-label-md text-text-muted">
                Belum ada peserta lulus pada periode ini.
            </div>
        </BaseCard>

        <BaseCard>
            <LineChart
                v-if="adaTren"
                :labels="trenKelulusan.labels"
                :data="trenKelulusan.persentase"
                title="Tingkat Kelulusan per Bulan"
                color-token="--color-success"
            />
            <div v-else class="flex h-64 items-center justify-center px-6 text-center text-label-md text-text-muted">
                Belum ada data kelulusan pada periode ini.
            </div>
        </BaseCard>
    </div>
</template>
