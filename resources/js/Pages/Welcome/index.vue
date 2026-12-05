<script setup>
import { Head } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';
import Navbar from '@/Pages/Welcome/Components/Navbar.vue';
import Hero from '@/Pages/Welcome/Components/Hero.vue';
import ProgramTes from '@/Pages/Welcome/Components/ProgramTes.vue';
import UpcomingTestSchedule from '@/Pages/Welcome/Components/UpcomingTestSchedule.vue';
import HowItWorks from '@/Pages/Welcome/Components/HowItWorks.vue';
import PlatformAdvantages from '@/Pages/Welcome/Components/PlatformAdvantages.vue';
import Tentang from '@/Pages/Welcome/Components/Tentang.vue';
import VisiMisi from '@/Pages/Welcome/Components/VisiMisi.vue';
import Faq from '@/Pages/Welcome/Components/Faq.vue';
import Kontak from '@/Pages/Welcome/Components/Kontak.vue';
import Footer from '@/Pages/Welcome/Components/Footer.vue';
import MobileBottomNav from '@/Pages/Welcome/Components/MobileBottomNav.vue';
import ScrollToTop from '@/Components/Shared/ScrollToTop.vue';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    slides: { type: Array, default: () => [] },
    programTes: { type: Array, default: () => [] },
    jadwalTes: { type: Array, default: () => [] },
    alurTes: { type: Array, default: () => [] },
    faq: { type: Array, default: () => [] },
    keunggulan: { type: Array, default: () => [] },
    tentang: { type: Object, default: null },
    visiMisi: { type: Object, default: null },
    kontak: { type: Object, default: null },
    subjekKontak: { type: Array, default: () => [] },
});

onMounted(() => {
    document.documentElement.classList.add('landing-smooth-scroll');

    const id = window.location.hash.slice(1);

    if (!id) return;

    requestAnimationFrame(() => {
        document.getElementById(id)?.scrollIntoView({ behavior: 'instant', block: 'start' });
    });
});

onUnmounted(() => {
    document.documentElement.classList.remove('landing-smooth-scroll');
});
</script>

<template>
    <Head title="UPY Language Test" />

    <div class="flex flex-col min-h-screen md:h-screen md:overflow-hidden bg-surface">
        <Navbar :can-login="canLogin" :can-register="canRegister" class="shrink-0" />

        <main class="flex-1 overflow-hidden relative">
            <div class="h-full overflow-y-auto overscroll-y-contain landing-scroll-area landing-smooth-scroll pt-6 md:pt-8">
                <div class="w-full px-4 md:px-12 xl:px-20">
                    <Hero :slides="slides" />
                    <ProgramTes v-if="programTes.length" :programs="programTes" />
                    <UpcomingTestSchedule :jadwal="jadwalTes" />
                    <HowItWorks v-if="alurTes.length" :steps="alurTes" />
                    <PlatformAdvantages v-if="keunggulan.length" :items="keunggulan" />
                    <Tentang v-if="tentang" :tentang="tentang" />
                    <VisiMisi v-if="visiMisi" :visi-misi="visiMisi" />
                    <Faq v-if="faq.length" :items="faq" />
                    <Kontak v-if="kontak" :kontak="kontak" :subjek-kontak="subjekKontak" />
                </div>
                <Footer :kontak="kontak" />
            </div>
            <ScrollToTop inline container=".landing-scroll-area" dock-selector="footer" />
        </main>

        <MobileBottomNav />
    </div>
</template>
