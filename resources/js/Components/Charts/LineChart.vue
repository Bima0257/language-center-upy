<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { Line } from 'vue-chartjs';
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
} from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, LineElement, PointElement, CategoryScale, LinearScale);

const props = defineProps({
    labels: { type: Array, default: () => [] },
    data: { type: Array, default: () => [] },
    title: { type: String, default: '' },
    colorToken: { type: String, default: '--color-success' },
    suffix: { type: String, default: '%' },
    max: { type: Number, default: 100 },
});

function themeColor(name) {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return value;
}

const chartData = ref(buildData());
const chartOptions = ref(buildOptions());

function buildData() {
    const color = themeColor(props.colorToken);

    return {
        labels: props.labels,
        datasets: [{
            label: props.title || 'Nilai',
            data: props.data,
            borderColor: color,
            backgroundColor: color,
            pointBackgroundColor: color,
            pointBorderColor: themeColor('--color-surface-white'),
            pointBorderWidth: 2,
            pointRadius: 3,
            pointHoverRadius: 5,
            borderWidth: 2.5,
            tension: 0.3,
            fill: false,
            spanGaps: false,
        }],
    };
}

function buildOptions() {
    const gridColor = themeColor('--color-outline-variant') + '33';

    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            title: {
                display: Boolean(props.title),
                text: props.title,
                color: themeColor('--color-text-heading'),
                font: { size: 14, weight: '600' },
                padding: { bottom: 12 },
            },
            tooltip: {
                callbacks: {
                    label: (context) => {
                        const value = context.parsed.y;

                        return value === null || value === undefined
                            ? 'Belum ada data'
                            : `${value}${props.suffix}`;
                    },
                },
            },
        },
        scales: {
            x: {
                ticks: {
                    color: themeColor('--color-text-body'),
                    autoSkip: true,
                    maxRotation: 30,
                },
                grid: { color: gridColor },
            },
            y: {
                beginAtZero: true,
                max: props.max,
                ticks: {
                    color: themeColor('--color-text-body'),
                    precision: 0,
                    callback: (value) => `${value}${props.suffix}`,
                },
                grid: { color: gridColor },
            },
        },
    };
}

function refresh() {
    chartData.value = buildData();
    chartOptions.value = buildOptions();
}

watch(
    () => [
        props.labels,
        props.data,
        props.title,
        props.colorToken,
        props.suffix,
        props.max,
    ],
    refresh,
    { deep: true },
);

onMounted(() => document.addEventListener('dashboard-theme-changed', refresh));
onUnmounted(() => document.removeEventListener('dashboard-theme-changed', refresh));
</script>

<template>
    <div class="h-56 sm:h-64">
        <Line :data="chartData" :options="chartOptions" />
    </div>
</template>
