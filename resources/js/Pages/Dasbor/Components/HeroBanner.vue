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
    <section>
        <div
            class="relative flex flex-col gap-4 overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-white p-5 text-text-heading shadow-soft lg:flex-row lg:items-center lg:gap-6 lg:p-6"
        >
            <div class="z-10 flex-1">
                <p class="mb-1.5 text-body-md text-text-muted">
                    Halo, {{ $page.props.auth.user.name }}!
                </p>
                <h3 class="mb-3 max-w-lg text-2xl font-bold leading-tight md:text-3xl">
                    {{ ringkasan }}
                </h3>

                <Link
                    :href="route(jumlahUjianTersedia > 0 ? 'ujian.tersedia' : 'ujian.riwayat')"
                    class="inline-flex items-center gap-2 rounded-full bg-primary px-6 py-2.5 text-title-lg font-semibold text-on-primary transition-all hover:bg-primary/90 active:scale-95"
                >
                    {{ jumlahUjianTersedia > 0 ? 'Mulai Tryout' : 'Lihat Riwayat' }}
                    <IconArrowRight :size="18" />
                </Link>
            </div>

            <div class="z-10 grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:w-auto">
                <div class="flex min-w-0 flex-col gap-1.5 rounded-2xl border border-outline-variant/30 bg-surface-container-low p-4">
                    <IconClipboardCheck class="text-primary" :size="24" stroke="1.5" />
                    <p class="text-xl font-bold text-text-heading">{{ jumlahUjianTersedia }}</p>
                    <p class="text-label-md font-medium text-text-muted">Tryout tersedia</p>
                </div>

                <div class="flex min-w-0 flex-col gap-1.5 rounded-2xl border border-outline-variant/30 bg-surface-container-low p-4">
                    <IconCalendarEvent class="text-primary" :size="24" stroke="1.5" />
                    <p class="text-xl font-bold text-text-heading">{{ ujianMendatang.length }}</p>
                    <p class="text-label-md font-medium text-text-muted">Jadwal terdekat</p>
                </div>
            </div>

        </div>
    </section>
</template>
