<script setup>
import { computed, ref, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import {
    IconCalendarEvent,
    IconCertificate,
    IconChartPie,
    IconClipboardCheck,
    IconFileDescription,
    IconUser,
} from "@tabler/icons-vue";
import { findActiveNavItem, getNav } from "@/Composables/useNav";

const page = usePage();
const roles = page.props.auth?.roles || [];
const permissions = page.props.auth?.permissions || [];
const portal = page.props.auth?.portal || (
    roles.includes("peserta")
        ? "peserta"
        : (roles.includes("admin") || roles.includes("superadmin") ? "admin" : "none")
);

const isPeserta = portal === "peserta";
const isAdmin = portal === "admin";

const nav = getNav(roles, permissions, portal);
const flatNav = nav.flatMap((item) =>
    item.children
        ? item.children.map((child) => ({ ...child, group: item.label }))
        : [item],
);

const tabPeserta = [
    { label: "Dasbor", icon: IconChartPie, route: "dasbor" },
    { label: "Pendaftaran", title: "Pendaftaran Ujian", icon: IconFileDescription, route: "ujian.pendaftaran.daftar" },
    { label: "Ujian", title: "Ujian Resmi", icon: IconCalendarEvent, route: "ujian.resmi" },
    { label: "Sertifikat", icon: IconCertificate, route: "ujian.sertifikat" },
    { label: "Profil", icon: IconUser, route: "profile.edit" },
];

const tabAdmin = [
    { label: "Dasbor", icon: IconChartPie, route: "dasbor" },
    { label: "Ujian", icon: IconClipboardCheck, route: "admin.ujian.daftar" },
    { label: "Pendaftaran", icon: IconFileDescription, route: "admin.pendaftaran-ujian.daftar" },
    { label: "Sertifikat", icon: IconCertificate, route: "admin.sertifikat.daftar" },
];

const kandidatTab = isPeserta ? tabPeserta : isAdmin ? tabAdmin : [tabPeserta[0]];

const tabs = kandidatTab.filter((tab) => {
    if (tab.route === "dasbor" || tab.route === "profile.edit") return true;

    return flatNav.some((item) => item.route === tab.route);
});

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

function tabAktif(tab) {
    if (tab.route === "profile.edit") {
        return activeRouteName.value?.startsWith("profile.");
    }

    return activeRoute.value === tab.route;
}

watch(
    () => page.url,
    () => {
        activeRouteName.value = currentRouteName();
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
            :title="tab.title || tab.label"
            :aria-label="tab.title || tab.label"
            class="flex min-w-0 flex-1 basis-0 flex-col items-center gap-0.5 px-0.5 py-1 transition-colors"
            :class="
                tabAktif(tab)
                    ? 'text-sidebar-text font-semibold'
                    : 'text-sidebar-text-muted hover:text-sidebar-text-hover'
            "
        >
            <component :is="tab.icon" :size="22" stroke="1.5" />
            <span class="w-full truncate text-center text-[10px] font-medium leading-tight sm:text-xs">
                {{ tab.label }}
            </span>
        </Link>
    </nav>
</template>
