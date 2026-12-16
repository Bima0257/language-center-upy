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

const tujuanUtama = computed(
    () => route(props.jumlahUjianTersedia > 0 ? 'ujian.tersedia' : 'ujian.pendaftaran.daftar'),
);

const labelUtama = computed(
    () => (props.jumlahUjianTersedia > 0 ? 'Mulai Tryout' : 'Daftar Ujian Resmi'),
);

const ringkasan = computed(() => {
    if (props.jumlahUjianTersedia > 0) {
        return 'Mulai tryout untuk mengukur kemampuan Bahasa Inggris Anda.';
    }

    return 'Pantau jadwal ujian resmi dan siapkan diri Anda untuk ujian.';
});
</script>

<template>
    <section>
        <div
            class="relative flex flex-col gap-3 overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-white p-4 text-text-heading shadow-soft sm:gap-4 sm:p-5 lg:flex-row lg:items-center lg:gap-6 lg:p-6"
        >
            <div class="z-10 flex-1">
                <p class="mb-1.5 text-body-md text-text-muted">
                    Halo, {{ $page.props.auth.user.name }}!
                </p>
                <h3 class="mb-3 max-w-lg text-xl font-bold leading-tight sm:text-2xl md:text-3xl">
                    {{ ringkasan }}
                </h3>

                <Link
                    :href="tujuanUtama"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-primary px-5 py-2.5 text-body-md font-semibold text-on-primary transition-all hover:bg-primary/90 active:scale-95 sm:w-auto sm:px-6 sm:text-title-lg"
                >
                    {{ labelUtama }}
                    <IconArrowRight :size="18" />
                </Link>
            </div>

            <div class="z-10 grid w-full grid-cols-2 gap-2.5 sm:gap-3 lg:w-auto">
                <div class="flex min-w-0 flex-col gap-1.5 rounded-2xl border border-outline-variant/30 bg-surface-container-low p-3.5 sm:p-4">
                    <IconClipboardCheck class="text-primary" :size="20" stroke="1.5" />
                    <p class="text-lg font-bold text-text-heading sm:text-xl">{{ jumlahUjianTersedia }}</p>
                    <p class="text-[12px] font-medium text-text-muted sm:text-label-md">Tryout tersedia</p>
                </div>

                <div class="flex min-w-0 flex-col gap-1.5 rounded-2xl border border-outline-variant/30 bg-surface-container-low p-3.5 sm:p-4">
                    <IconCalendarEvent class="text-primary" :size="20" stroke="1.5" />
                    <p class="text-lg font-bold text-text-heading sm:text-xl">{{ ujianMendatang.length }}</p>
                    <p class="text-[12px] font-medium text-text-muted sm:text-label-md">Jadwal terdekat</p>
                </div>
            </div>

        </div>
    </section>
</template>
