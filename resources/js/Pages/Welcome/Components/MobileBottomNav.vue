<script setup>
import { Link } from '@inertiajs/vue3';
import { IconHome, IconLayoutGrid, IconSparkles, IconLogin2, IconUserPlus } from '@tabler/icons-vue';
import { ref, onMounted, onUnmounted } from 'vue';

const activeSection = ref('home');

const sections = [
    { id: 'home', label: 'Beranda', icon: IconHome, href: '#home' },
    { id: 'program-tes', label: 'Program', icon: IconSparkles, href: '#program-tes' },
    { id: 'platform-advantages', label: 'Keunggulan', icon: IconLayoutGrid, href: '#platform-advantages' },
    { id: 'login', label: 'Masuk', icon: IconLogin2, href: route('login') },
    { id: 'signup', label: 'Daftar', icon: IconUserPlus, href: route('register') },
];

function scrollTo(id) {
    const el = document.getElementById(id);
    if (el) el.scrollIntoView({ behavior: 'smooth' });
}

function posisiSection(id) {
    const el = document.getElementById(id);

    return el ? el.getBoundingClientRect().top + window.scrollY : Number.POSITIVE_INFINITY;
}

function onScroll() {
    const posisi = window.scrollY + 100;

    if (posisi >= posisiSection('platform-advantages')) {
        activeSection.value = 'platform-advantages';
    } else if (posisi >= posisiSection('program-tes')) {
        activeSection.value = 'program-tes';
    } else {
        activeSection.value = 'home';
    }
}

onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});

onUnmounted(() => window.removeEventListener('scroll', onScroll));
</script>

<template>
    <nav aria-label="Navigasi utama" class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-surface-white border-t border-outline-variant/30 dark:border-t-transparent shadow-lg">
        <div class="flex items-center justify-around h-16">
            <template v-for="item in sections" :key="item.id">
                <Link
                    v-if="item.id === 'login' || item.id === 'signup'"
                    :href="item.href"
                    class="flex flex-col items-center gap-0.5 rounded-lg px-1.5 py-1 transition-colors font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2"
                    :class="activeSection === item.id ? 'text-primary-container' : 'text-text-muted'"
                >
                    <component :is="item.icon" :size="22" stroke="1.5" />
                    <span class="text-xs font-medium whitespace-nowrap">{{ item.label }}</span>
                </Link>
                <button
                    v-else
                    type="button"
                    class="flex flex-col items-center gap-0.5 rounded-lg px-1.5 py-1 transition-colors font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2"
                    :class="activeSection === item.id ? 'text-primary-container' : 'text-text-muted'"
                    :aria-current="activeSection === item.id ? 'location' : undefined"
                    @click="scrollTo(item.id)"
                >
                    <component :is="item.icon" :size="22" stroke="1.5" />
                    <span class="text-xs font-medium whitespace-nowrap">{{ item.label }}</span>
                </button>
            </template>
        </div>
    </nav>
</template>
