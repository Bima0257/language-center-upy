<script setup>
import { IconExternalLink, IconListCheck, IconBrain, IconSchool, IconChartBar, IconMessages, IconBroadcast } from '@tabler/icons-vue';
import { h } from 'vue';

const features = [
    {
        title: 'Try Out Lengkap',
        description: 'Simulasi ujian realistis yang menyerupai kondisi Tes Bahasa sebenarnya.',
        icon: h(IconListCheck),
    },
    {
        title: 'Penilaian AI untuk Speaking',
        description: 'Umpan balik instan dan objektif pada pengucapan dan kefasihan bertenaga AI.',
        icon: h(IconBrain),
    },
    {
        title: 'Pelajaran Section',
        description: 'Modul kurasi yang berfokus pada tata bahasa, kosakata, dan teknik membaca akademik.',
        icon: h(IconSchool),
    },
    {
        title: 'Pelacakan Kemajuan',
        description: 'Dasbor visual yang menyoroti kekuatan dan area yang perlu perbaikan.',
        icon: h(IconChartBar),
    },
    {
        title: 'Umpan Balik Ahli',
        description: 'Wawasan personal dari instruktur bersertifikat untuk tulisan dan respons kompleks.',
        icon: h(IconMessages),
    },
    {
        title: 'Sesi Langsung',
        description: 'Lokakarya kelompok interaktif harian untuk membahas part tes tersulit bersama.',
        icon: h(IconBroadcast),
    },
];
</script>

<template>
    <section id="features" class="w-full mb-16 px-4 md:px-app-margin">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h2 class="text-text-heading text-headline-md font-bold">
                    Kenapa UPY Language Test?
                </h2>
                <p class="text-text-muted text-body-md">
                    Alat canggih untuk membantu Anda meraih skor Tes Bahasa.
                </p>
            </div>
            <a href="#" class="text-primary font-bold flex items-center gap-1 hover:underline text-sm">
                Lihat semua fitur
                <IconExternalLink :size="16" />
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-card-gap">
            <div v-for="feature in features" :key="feature.title"
                 class="bg-surface-white p-inner-padding rounded-2xl shadow-standard hover:-translate-y-1 transition-all cursor-pointer group">
                <BaseIconBadge :size="48" class="mb-6">
                    <component :is="feature.icon" class="group-hover:scale-110 transition-transform" :size="24" stroke="1.5" />
                </BaseIconBadge>
                <h3 class="text-text-heading text-title-lg font-semibold mb-2">{{ feature.title }}</h3>
                <p class="text-text-body text-body-md">{{ feature.description }}</p>
            </div>
        </div>
    </section>
</template>
