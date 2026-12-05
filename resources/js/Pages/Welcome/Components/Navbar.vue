<script setup>
import { Link } from '@inertiajs/vue3';
import { IconMenu2, IconX, IconSun, IconMoon } from '@tabler/icons-vue';
import { ref } from 'vue';
import { useTheme } from '@/Composables/useTheme';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    anchorBase: { type: String, default: '' },
});

const mobileMenuOpen = ref(false);

const navigationLinks = [
    { label: 'Beranda', href: '#home' },
    { label: 'Program Tes', href: '#program-tes' },
    { label: 'Jadwal Tes', href: '#jadwal-tes' },
    { label: 'Tentang', href: '#about' },
    { label: 'Kontak', href: '#kontak' },
];

const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <nav v-bind="$attrs" aria-label="Navigasi halaman" class="bg-surface-white w-full py-4 shadow-xs sticky top-0 z-50">
        <div class="flex w-full items-center justify-between px-4 md:px-12 xl:px-20">
            <div class="flex items-center gap-2">
                <img src="/assets/image/brand/logo-upy.png" alt="UPY Language Test" class="h-10 w-auto object-contain" />
                <span class="hidden xl:inline text-headline-md font-bold text-text-heading">UPY Language Test</span>
            </div>

            <div class="hidden md:flex items-center gap-4 lg:gap-6 xl:gap-8">
                <a
                    v-for="link in navigationLinks"
                    :key="link.label"
                    :href="`${anchorBase}${link.href}`"
                    class="rounded-md text-text-body hover:text-primary transition-colors duration-200 text-label-md font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2"
                >
                    {{ link.label }}
                </a>
            </div>

            <div class="flex items-center gap-4">
                <button @click="toggleTheme"
                        class="w-9 h-9 rounded-full flex items-center justify-center transition-colors hover:bg-surface-container-low font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2"
                        :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
                        :aria-label="isDark ? 'Mode Terang' : 'Mode Gelap'">
                    <IconSun v-if="isDark" :size="18" class="text-text-body transition-transform hover:rotate-90" />
                    <IconMoon v-else :size="18" class="text-text-body transition-transform hover:rotate-12" />
                </button>
                <div class="hidden lg:flex items-center gap-2">
                    <Link :href="route('login')" class="rounded-md px-5 py-2 text-primary font-bold text-label-md hover:opacity-80 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2">
                        Masuk
                    </Link>
                    <Link :href="route('register')" class="bg-accent text-on-accent px-6 py-2.5 rounded-full font-bold text-label-md active:scale-95 transition-transform hover:bg-accent/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2">
                        Daftar
                    </Link>
                </div>
                <BaseIconButton
                    :size="36"
                    class="md:hidden"
                    :aria-label="mobileMenuOpen ? 'Tutup menu' : 'Buka menu'"
                    :aria-expanded="mobileMenuOpen"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <IconMenu2 v-if="!mobileMenuOpen" class="text-primary" :size="24" />
                    <IconX v-else class="text-primary" :size="24" />
                </BaseIconButton>
            </div>
        </div>
    </nav>

    <div v-if="mobileMenuOpen" class="md:hidden bg-surface-white border-t border-outline-variant/30">
        <div class="w-full px-4 py-4 space-y-3">
            <a
                v-for="link in navigationLinks"
                :key="link.label"
                :href="`${anchorBase}${link.href}`"
                class="block rounded-md text-text-body text-body-md py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2"
                @click="mobileMenuOpen = false"
            >
                {{ link.label }}
            </a>
            <hr class="border-outline-variant/30">
            <Link :href="route('login')" class="block rounded-md text-primary font-bold text-label-md py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2">Masuk</Link>
            <Link :href="route('register')" class="block bg-accent text-on-accent px-6 py-2.5 rounded-full font-bold text-label-md text-center focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2">
                Daftar
            </Link>
        </div>
    </div>
</template>
