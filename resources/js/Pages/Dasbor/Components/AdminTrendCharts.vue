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
});

const adaTren = computed(() => (props.trenKelulusan.persentase || []).some((value) => value !== null));
</script>

<template>
    <BaseCard padding="p-4 sm:p-6">
        <div
            v-if="ringkasanKelulusan.total > 0"
            class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-label-md text-text-muted"
        >
            <span>Total sesi: <strong class="text-text-heading">{{ ringkasanKelulusan.total }}</strong></span>
            <span>Peserta unik: <strong class="text-text-heading">{{ ringkasanKelulusan.peserta }}</strong></span>
            <span>Lulus: <strong class="text-success">{{ ringkasanKelulusan.lulus }}</strong></span>
            <span>Tidak lulus: <strong class="text-error-red">{{ ringkasanKelulusan.tidak_lulus }}</strong></span>
            <span v-if="ringkasanKelulusan.persentase !== null">
                Persentase: <strong class="text-text-heading">{{ ringkasanKelulusan.persentase }}%</strong>
            </span>
        </div>
        <LineChart
            v-if="adaTren"
            :labels="trenKelulusan.labels"
            :data="trenKelulusan.persentase"
            title="Tingkat Kelulusan per Bulan (12 Bulan Terakhir)"
            color-token="--color-success"
        />
        <div v-else class="flex h-56 items-center justify-center px-4 text-center text-label-md text-text-muted sm:h-64 sm:px-6">
            Belum ada data kelulusan pada periode ini.
        </div>
    </BaseCard>
</template>
