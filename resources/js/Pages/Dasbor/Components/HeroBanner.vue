<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    IconArrowRight,
    IconCalendarEvent,
    IconClipboardCheck,
} from '@tabler/icons-vue';

const props = defineProps({
    statistik: { type: Object, default: () => ({}) },
    jumlahUjianTersedia: { type: Number, default: 0 },
    ujianMendatang: { type: Array, default: () => [] },
});

const totalSelesai = computed(
    () => (props.statistik.tryoutSelesai || 0) + (props.statistik.ujianResmiSelesai || 0),
);

const ringkasan = computed(() => {
    if (totalSelesai.value === 0) {
        return 'Belum ada ujian yang selesai. Mulai tryout untuk mengukur kemampuan Anda.';
    }

    const skor = props.statistik.rataRataSkor;

    if (skor === null || skor === undefined) {
        return `Anda sudah menyelesaikan ${totalSelesai.value} ujian.`;
    }

    return `Anda sudah menyelesaikan ${totalSelesai.value} ujian dengan rata-rata skor ${skor}.`;
});
</script>

<template>
    <section class="mb-10">
        <div
            class="relative flex flex-col gap-8 overflow-hidden rounded-2xl bg-primary-container p-8 text-on-primary-container md:flex-row md:items-center"
        >
            <div class="z-10 flex-1">
                <p class="mb-2 text-body-md opacity-70">
                    Halo, {{ $page.props.auth.user.name }}!
                </p>
                <h3 class="mb-4 max-w-lg text-3xl font-bold leading-tight md:text-4xl">
                    {{ ringkasan }}
                </h3>

                <Link
                    :href="route(jumlahUjianTersedia > 0 ? 'ujian.tersedia' : 'ujian.riwayat')"
                    class="inline-flex items-center gap-2 rounded-full bg-surface-white px-8 py-3 text-title-lg font-semibold text-primary transition-all hover:bg-surface-container active:scale-95"
                >
                    {{ jumlahUjianTersedia > 0 ? 'Mulai Tryout' : 'Lihat Riwayat' }}
                    <IconArrowRight :size="18" />
                </Link>
            </div>

            <div class="z-10 grid w-full grid-cols-1 gap-4 sm:grid-cols-2 md:w-auto">
                <div class="flex min-w-[180px] flex-col gap-2 rounded-2xl bg-surface-white p-4 shadow-lg">
                    <IconClipboardCheck class="text-primary" :size="28" stroke="1.5" />
                    <p class="text-2xl font-bold text-text-heading">{{ jumlahUjianTersedia }}</p>
                    <p class="text-label-md font-medium text-text-muted">Tryout tersedia</p>
                </div>

                <div class="flex min-w-[180px] flex-col gap-2 rounded-2xl bg-surface-white p-4 shadow-lg">
                    <IconCalendarEvent class="text-primary" :size="28" stroke="1.5" />
                    <p class="text-2xl font-bold text-text-heading">{{ ujianMendatang.length }}</p>
                    <p class="text-label-md font-medium text-text-muted">Jadwal terdekat</p>
                </div>
            </div>

            <div
                class="absolute -right-20 -top-20 h-80 w-80 rounded-full bg-secondary-container/20 blur-[100px]"
            ></div>
            <div
                class="absolute -bottom-20 -left-20 h-60 w-60 rounded-full bg-pastel-purple/10 blur-[80px]"
            ></div>
        </div>
    </section>
</template>
