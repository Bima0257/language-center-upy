<script setup>
import { computed } from 'vue';
import { IconMail, IconMapPin, IconPhone } from '@tabler/icons-vue';
import { sosialMediaMeta } from '@/constants/sosialMedia';

const props = defineProps({
    anchorBase: { type: String, default: '' },
    kontak: { type: Object, default: null },
});

const currentYear = new Date().getFullYear();

const navigationLinks = [
    { label: 'Beranda', href: '#home' },
    { label: 'Program Tes', href: '#program-tes' },
    { label: 'Jadwal Tes', href: '#jadwal-tes' },
    { label: 'Keunggulan', href: '#platform-advantages' },
    { label: 'Tentang', href: '#about' },
    { label: 'Visi & Misi', href: '#visi-misi' },
    { label: 'FAQ', href: '#faq' },
    { label: 'Kontak', href: '#kontak' },
];

const kolomMenu = computed(() => {
    const hasil = [];

    for (let i = 0; i < navigationLinks.length; i += 4) {
        hasil.push(navigationLinks.slice(i, i + 4));
    }

    return hasil;
});

const contactItems = computed(() => {
    const items = [];

    if (props.kontak?.alamat) {
        items.push({
            label: 'Alamat',
            value: props.kontak.alamat,
            href: props.kontak.maps_url || null,
            external: Boolean(props.kontak.maps_url),
            icon: IconMapPin,
        });
    }

    if (props.kontak?.email) {
        items.push({
            label: 'Email',
            value: props.kontak.email,
            href: `mailto:${props.kontak.email}`,
            external: false,
            icon: IconMail,
        });
    }

    if (props.kontak?.telepon) {
        items.push({
            label: 'Telepon',
            value: props.kontak.telepon,
            href: `tel:${String(props.kontak.telepon).replace(/[^\d+]/g, '')}`,
            external: false,
            icon: IconPhone,
        });
    }

    return items;
});

const socialLinks = computed(() => (props.kontak?.sosial_media ?? []).map((item) => {
    const meta = sosialMediaMeta(item.platform);

    return {
        label: meta.label,
        href: item.url,
        icon: meta.icon,
    };
}));

const hasContact = computed(() => contactItems.value.length > 0);
const hasSocial = computed(() => socialLinks.value.length > 0);

const gridClass = computed(() => {
    if (hasContact.value && hasSocial.value) {
        return 'lg:grid-cols-[minmax(0,1fr)_max-content_minmax(0,1fr)_max-content]';
    }

    if (hasContact.value) {
        return 'lg:grid-cols-[minmax(0,1fr)_max-content_minmax(0,1fr)]';
    }

    if (hasSocial.value) {
        return 'lg:grid-cols-[minmax(0,1fr)_max-content_max-content]';
    }

    return 'lg:grid-cols-[minmax(0,28fr)_minmax(0,72fr)]';
});

const supportLinks = [
    { label: 'Verifikasi Sertifikat', href: route('sertifikat.scan') },
    { label: 'Panduan', href: '#how-it-works' },
    { label: 'Bantuan', href: '#faq' },
];

function resolveHref(href) {
    if (!href.startsWith('#')) return href;

    return `${props.anchorBase}${href}`;
}
</script>

<template>
    <footer class="w-full border-t border-outline-variant/50 bg-surface-container">
        <div class="w-full px-4 pb-8 pt-8 md:px-12 md:pb-6 md:pt-10 xl:px-20">
            <div
                class="grid grid-cols-1 items-start gap-x-6 gap-y-5 md:grid-cols-2 md:gap-x-6 md:gap-y-6 lg:gap-x-10"
                :class="gridClass"
            >
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <img
                            src="/assets/image/brand/logo-upy.png"
                            alt="UPY Language Test"
                            class="h-9 w-auto shrink-0 object-contain"
                        />
                        <span class="text-[18px] font-bold leading-tight text-text-heading sm:text-[20px]">
                            UPY Language Test
                        </span>
                    </div>

                    <p class="mt-3.5 text-[13px] leading-[1.7] text-text-muted">
                        Platform tes bahasa Inggris Universitas PGRI Yogyakarta untuk mendukung pengukuran
                        dan pengembangan kompetensi bahasa Inggris dalam kebutuhan akademik maupun
                        profesional.
                    </p>
                </div>

                <nav aria-label="Navigasi footer">
                    <div class="mb-4">
                        <h2 class="text-[15px] font-semibold text-text-heading">Menu</h2>
                        <span class="mt-2 block h-0.5 w-7 rounded-full bg-accent" aria-hidden="true" />
                    </div>

                    <div class="flex gap-x-6">
                        <ul
                            v-for="(kolom, index) in kolomMenu"
                            :key="index"
                            class="space-y-0.5 md:space-y-1"
                        >
                            <li v-for="link in kolom" :key="link.label" class="min-w-0">
                                <a
                                    :href="resolveHref(link.href)"
                                    class="inline-flex min-h-11 items-center whitespace-nowrap text-[14px] text-text-muted transition-colors duration-150 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-container motion-reduce:transition-none md:min-h-0 md:py-1"
                                >
                                    {{ link.label }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>

                <div v-if="hasContact">
                    <div class="mb-4">
                        <h2 class="text-[15px] font-semibold text-text-heading">Hubungi Kami</h2>
                        <span class="mt-2 block h-0.5 w-7 rounded-full bg-accent" aria-hidden="true" />
                    </div>

                    <address class="not-italic space-y-3">
                        <div
                            v-for="item in contactItems"
                            :key="item.label"
                            class="flex items-start gap-3 text-[13px] leading-[1.65] text-text-muted"
                        >
                            <span
                                class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary"
                                aria-hidden="true"
                            >
                                <component :is="item.icon" :size="16" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <span class="sr-only">{{ item.label }}: </span>
                                <a
                                    v-if="item.href"
                                    :href="item.href"
                                    :target="item.external ? '_blank' : undefined"
                                    :rel="item.external ? 'noopener noreferrer' : undefined"
                                    class="inline-flex min-h-11 max-w-full items-center break-all transition-colors duration-150 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-container motion-reduce:transition-none md:min-h-0"
                                >
                                    {{ item.value }}
                                </a>
                                <span v-else class="break-words">{{ item.value }}</span>
                            </div>
                        </div>
                    </address>
                </div>

                <div v-if="hasSocial" class="lg:max-w-[124px]">
                    <div class="mb-4">
                        <h2 class="text-[15px] font-semibold text-text-heading">Ikuti Kami</h2>
                        <span class="mt-2 block h-0.5 w-7 rounded-full bg-accent" aria-hidden="true" />
                    </div>

                    <ul class="flex flex-wrap items-center gap-2">
                        <li v-for="item in socialLinks" :key="item.label">
                            <a
                                :href="item.href"
                                target="_blank"
                                rel="noopener noreferrer"
                                :aria-label="item.label"
                                class="group flex h-11 w-11 items-center justify-center rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-container md:h-9 md:w-9"
                            >
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-surface-container-low text-text-body transition-colors duration-150 group-hover:bg-surface-white group-hover:text-primary group-focus-visible:bg-surface-white group-focus-visible:text-primary motion-reduce:transition-none md:h-9 md:w-9"
                                >
                                    <component :is="item.icon" :size="17" aria-hidden="true" />
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-6 border-t border-outline-variant/50 pt-4 md:mt-8 md:pt-5">
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <p class="text-[12px] leading-relaxed text-text-muted md:text-[13px]">
                        &copy; {{ currentYear }} UPY Language Test. All rights reserved.
                    </p>

                    <ul class="flex flex-wrap items-center gap-x-5 gap-y-1.5" aria-label="Tautan bantuan">
                        <li v-for="link in supportLinks" :key="link.label">
                            <a
                                :href="resolveHref(link.href)"
                                class="inline-flex min-h-11 items-center text-[12px] font-medium text-text-muted transition-colors duration-150 hover:text-text-heading focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-container motion-reduce:transition-none sm:min-h-0"
                            >
                                {{ link.label }}
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>
</template>
