<script setup>
import { Head } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import Navbar from '@/Pages/Welcome/Components/Navbar.vue';
import Hero from '@/Pages/Welcome/Components/Hero.vue';
import ProgramTes from '@/Pages/Welcome/Components/ProgramTes.vue';
import HowItWorks from '@/Pages/Welcome/Components/HowItWorks.vue';
import Features from '@/Pages/Welcome/Components/Features.vue';
import CTA from '@/Pages/Welcome/Components/CTA.vue';
import Footer from '@/Pages/Welcome/Components/Footer.vue';
import MobileBottomNav from '@/Pages/Welcome/Components/MobileBottomNav.vue';
import ScrollToTop from '@/Components/Shared/ScrollToTop.vue';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    slides: { type: Array, default: () => [] },
    programTes: { type: Array, default: () => [] },
    alurTes: { type: Array, default: () => [] },
});

onMounted(() => {
    const id = window.location.hash.slice(1);

    if (!id) return;

    requestAnimationFrame(() => {
        document.getElementById(id)?.scrollIntoView({ block: 'start' });
    });
});
</script>

<template>
    <Head title="UPY Language Test" />

    <div class="flex flex-col min-h-screen md:h-screen md:overflow-hidden bg-surface">
        <Navbar :can-login="canLogin" :can-register="canRegister" class="shrink-0" />

        <main class="flex-1 overflow-hidden relative">
            <div class="h-full overflow-y-auto overscroll-y-contain landing-scroll-area pt-6 md:pt-8">
                <div class="mx-auto w-full max-w-[1600px] px-4 md:px-12 xl:px-20">
                    <Hero :slides="slides" />
                    <ProgramTes v-if="programTes.length" :programs="programTes" />
                    <HowItWorks v-if="alurTes.length" :steps="alurTes" />
                    <Features />
                    <div id="pricing">
                        <CTA />
                    </div>
                </div>
                <Footer />
            </div>
            <ScrollToTop inline container=".landing-scroll-area" />
        </main>

        <MobileBottomNav />
    </div>
</template>
