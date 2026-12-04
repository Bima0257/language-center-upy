<script setup>
import { computed, ref, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import {
    IconCalendarEvent,
    IconCertificate,
    IconChartPie,
    IconClipboardCheck,
    IconDots,
    IconFileDescription,
    IconHistory,
    IconLogout,
    IconUser,
    IconX,
} from "@tabler/icons-vue";
import BaseModal from "@/Components/Base/BaseModal.vue";
import BaseModalHeader from "@/Components/Base/BaseModalHeader.vue";
import { findActiveNavItem, getNav } from "@/Composables/useNav";

const page = usePage();
const roles = page.props.auth?.roles || [];
const permissions = page.props.auth?.permissions || [];

const isPeserta = roles.includes("peserta");
const isAdmin = roles.includes("admin") || roles.includes("superadmin");

const nav = getNav(roles, permissions);
const flatNav = nav.flatMap((item) =>
    item.children
        ? item.children.map((child) => ({ ...child, group: item.label }))
        : [item],
);

const tabPeserta = [
    { label: "Dasbor", icon: IconChartPie, route: "dasbor" },
    { label: "Tryout", icon: IconClipboardCheck, route: "ujian.tersedia" },
    { label: "Ujian Resmi", icon: IconCalendarEvent, route: "ujian.resmi" },
    { label: "Riwayat", icon: IconHistory, route: "ujian.riwayat" },
];

const tabAdmin = [
    { label: "Dasbor", icon: IconChartPie, route: "dasbor" },
    { label: "Ujian", icon: IconClipboardCheck, route: "admin.ujian.daftar" },
    { label: "Pendaftaran", icon: IconFileDescription, route: "admin.pendaftaran-ujian.daftar" },
    { label: "Sertifikat", icon: IconCertificate, route: "admin.sertifikat.daftar" },
];

const kandidatTab = isPeserta ? tabPeserta : isAdmin ? tabAdmin : [tabPeserta[0]];

const tabs = kandidatTab.filter(
    (tab) => tab.route === "dasbor" || flatNav.some((item) => item.route === tab.route),
);

const secondaryItems = computed(() => {
    const primaryRoutes = new Set(tabs.map((tab) => tab.route));

    return flatNav.filter(
        (item) => item.route && item.route !== "#" && !primaryRoutes.has(item.route),
    );
});

const showMore = ref(false);

function currentRouteName() {
    try {
        const current = window.route()?.current?.();

        return typeof current === "string" && current ? current : null;
    } catch {
        return null;
    }
}

const activeRouteName = ref(currentRouteName());
const activeNav = computed(() => findActiveNavItem(nav, activeRouteName.value));
const activeRoute = computed(() => activeNav.value?.item?.route || null);

const lebihAktif = computed(() => {
    if (activeRouteName.value?.startsWith("profile.")) return true;

    return (
        activeRoute.value !== null &&
        !tabs.some((tab) => tab.route === activeRoute.value)
    );
});

function tabAktif(tab) {
    return activeRoute.value === tab.route;
}

function tutupMenu() {
    showMore.value = false;
}

watch(
    () => page.url,
    () => {
        activeRouteName.value = currentRouteName();
        showMore.value = false;
    },
);
</script>

<template>
    <nav
        class="md:hidden fixed bottom-0 left-0 right-0 bg-sidebar border-t border-on-primary-container/10 px-2 py-2 flex justify-between items-center z-50"
        aria-label="Navigasi utama"
    >
        <Link
            v-for="tab in tabs"
            :key="tab.route"
            :href="route(tab.route)"
            class="flex flex-col items-center gap-0.5 px-1 py-1 transition-colors"
            :class="
                tabAktif(tab)
                    ? 'text-sidebar-text font-semibold'
                    : 'text-sidebar-text-muted hover:text-sidebar-text-hover'
            "
        >
            <component :is="tab.icon" :size="22" stroke="1.5" />
            <span class="text-xs font-medium whitespace-nowrap">{{ tab.label }}</span>
        </Link>

        <button
            type="button"
            class="flex flex-col items-center gap-0.5 px-1 py-1 transition-colors"
            :class="
                lebihAktif || showMore
                    ? 'text-sidebar-text font-semibold'
                    : 'text-sidebar-text-muted hover:text-sidebar-text-hover'
            "
            @click="showMore = true"
        >
            <IconDots :size="22" stroke="1.5" />
            <span class="text-xs font-medium whitespace-nowrap">Lainnya</span>
        </button>
    </nav>

    <BaseModal
        :show="showMore"
        max-width="md"
        aria-labelledby="menu-lainnya-title"
        @close="tutupMenu"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start justify-between gap-3 px-5 py-4">
                    <div class="min-w-0">
                        <h2
                            id="menu-lainnya-title"
                            class="text-title-lg font-semibold text-text-heading"
                        >
                            Menu Lainnya
                        </h2>
                        <p class="truncate text-label-md text-text-muted">
                            {{ page.props.auth.user.name }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="shrink-0 rounded-full p-1.5 text-text-muted transition-colors hover:bg-surface-container-low hover:text-text-heading"
                        aria-label="Tutup menu"
                        @click="tutupMenu"
                    >
                        <IconX :size="20" />
                    </button>
                </div>
            </BaseModalHeader>
        </template>

        <nav class="space-y-1 p-3">
            <Link
                v-for="item in secondaryItems"
                :key="item.route"
                :href="route(item.route)"
                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-body-md text-text-body transition-colors hover:bg-surface-container-low"
                @click="tutupMenu"
            >
                <component
                    :is="item.icon"
                    :size="20"
                    stroke="1.5"
                    class="shrink-0 text-text-muted"
                />
                <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
            </Link>

            <div class="my-2 border-t border-outline-variant/40"></div>

            <Link
                :href="route('profile.edit')"
                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-body-md text-text-body transition-colors hover:bg-surface-container-low"
                @click="tutupMenu"
            >
                <IconUser :size="20" stroke="1.5" class="shrink-0 text-text-muted" />
                <span class="min-w-0 flex-1 truncate">Profil</span>
            </Link>

            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-body-md font-semibold text-error-red transition-colors hover:bg-error-red/5"
                @click="tutupMenu"
            >
                <IconLogout :size="20" stroke="1.5" class="shrink-0" />
                <span class="min-w-0 flex-1 truncate">Keluar</span>
            </Link>
        </nav>
    </BaseModal>
</template>
