<script setup>
import { Link } from '@inertiajs/vue3';
import { IconMenu2, IconX, IconSun, IconMoon } from '@tabler/icons-vue';
import { ref } from 'vue';
import { useTheme } from '@/Composables/useTheme';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';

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
    <div v-bind="$attrs" class="relative z-50 shrink-0">
        <nav aria-label="Navigasi halaman" class="sticky top-0 z-50 w-full bg-surface-white py-4 shadow-xs">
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
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-full font-semibold transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2"
                        :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
                        :aria-label="isDark ? 'Mode Terang' : 'Mode Gelap'"
                        @click="toggleTheme"
                    >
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
                        type="button"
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

        <div v-if="mobileMenuOpen" class="absolute inset-x-0 top-full z-50 border-t border-outline-variant/30 bg-surface-white shadow-lg md:hidden">
            <div class="w-full space-y-3 px-4 py-4">
                <a
                    v-for="link in navigationLinks"
                    :key="link.label"
                    :href="`${anchorBase}${link.href}`"
                    class="block rounded-md py-2 text-body-md text-text-body focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2"
                    @click="mobileMenuOpen = false"
                >
                    {{ link.label }}
                </a>
                <hr class="border-outline-variant/30">
                <Link v-if="canLogin" :href="route('login')" class="block rounded-md py-2 text-label-md font-bold text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2">Masuk</Link>
                <Link v-if="canRegister" :href="route('register')" class="block rounded-full bg-accent px-6 py-2.5 text-center text-label-md font-bold text-on-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2">
                    Daftar
                </Link>
            </div>
        </div>
    </div>
</template>
