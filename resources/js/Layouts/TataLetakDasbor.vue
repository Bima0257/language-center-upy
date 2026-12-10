<script setup>
import { computed, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Sidebar from "@/Layouts/Dasbor/Components/Sidebar.vue";
import TopBar from "@/Layouts/Dasbor/Components/TopBar.vue";
import MobileNav from "@/Layouts/Dasbor/Components/MobileNav.vue";
import ScrollToTop from "@/Components/Shared/ScrollToTop.vue";
import ConfirmDialog from "@/Components/Shared/ConfirmDialog.vue";
import UserGuide from "@/Components/Shared/UserGuide.vue";
import Breadcrumb from "@/Layouts/Dasbor/Components/Breadcrumb.vue";
import PageHeader from "@/Layouts/Dasbor/Components/PageHeader.vue";
import { getBreadcrumbs } from "@/Composables/useNav";
import { getDashboardGuide } from "@/Composables/useDashboardGuide";

const props = defineProps({
    title: { type: String, default: "Dasbor" },
    subtitle: { type: String, default: "" },
    hideHeader: { type: Boolean, default: false },
    breadcrumbs: { type: Array, default: null },
    backHref: { type: String, default: null },
    backLabel: { type: String, default: "Kembali" },
    preferHistory: { type: Boolean, default: true },
    compact: { type: Boolean, default: false },
});

const breadcrumbs = props.breadcrumbs || getBreadcrumbs(props.title);

const sidebarCollapsed = ref(false);

const page = usePage();
const appVersion = page.props.app?.version || "";
const currentYear = new Date().getFullYear();

function currentRouteName() {
    try {
        const current = window.route()?.current?.();

        return typeof current === "string" && current ? current : null;
    } catch {
        return null;
    }
}

const activeRouteName = ref(currentRouteName());
const isAdmin = computed(() => {
    const roles = page.props.auth?.roles || [];

    return roles.includes("admin") || roles.includes("superadmin");
});
const dashboardGuide = computed(() =>
    isAdmin.value ? getDashboardGuide(activeRouteName.value) : null,
);

watch(
    () => page.url,
    () => {
        activeRouteName.value = currentRouteName();
    },
);
</script>

<template>
    <div class="min-h-screen md:h-screen md:overflow-hidden flex">
        <Sidebar
            :collapsed="sidebarCollapsed"
        />
        <main class="flex-1 flex flex-col min-w-0 overflow-hidden relative">
            <TopBar @toggle-sidebar="sidebarCollapsed = !sidebarCollapsed" />
            <div
                class="flex-1 overflow-y-auto overscroll-y-contain app-scrollbar dashboard-scroll-area bg-surface"
            >
                <div
                    class="min-h-full flex flex-col"
                    :class="props.compact ? 'p-4 pb-24 md:p-6 md:pb-6' : 'p-8 pb-24 md:pb-8'"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                        :class="props.compact ? 'mb-3' : 'mb-6'"
                    >
                        <Breadcrumb :items="breadcrumbs" class="min-w-0 flex-1" />
                        <div
                            v-if="$slots['breadcrumb-actions']"
                            class="ml-auto flex shrink-0 items-center gap-2"
                        >
                            <UserGuide
                                v-if="dashboardGuide && props.hideHeader"
                                :title="dashboardGuide.title"
                                :steps="dashboardGuide.steps"
                                :rules="dashboardGuide.rules"
                                button-label="Panduan"
                            />
                            <slot name="breadcrumb-actions" />
                        </div>
                        <UserGuide
                            v-else-if="dashboardGuide && props.hideHeader"
                            :title="dashboardGuide.title"
                            :steps="dashboardGuide.steps"
                            :rules="dashboardGuide.rules"
                            button-label="Panduan"
                        />
                    </div>
                    <PageHeader
                        v-if="!hideHeader"
                        :title="title"
                        :subtitle="subtitle"
                        :back-href="backHref"
                        :back-label="backLabel"
                        :prefer-history="preferHistory"
                    >
                        <template #actions>
                            <UserGuide
                                v-if="dashboardGuide && !props.hideHeader"
                                :title="dashboardGuide.title"
                                :steps="dashboardGuide.steps"
                                :rules="dashboardGuide.rules"
                                button-label="Panduan"
                            />
                            <slot name="header-actions" />
                        </template>
                    </PageHeader>
                    <BaseBackButton
                        v-else-if="backHref"
                        :href="backHref"
                        :label="backLabel"
                        :prefer-history="preferHistory"
                        class="mb-6"
                    />
                    <slot />
                    <div
                        class="mt-auto"
                        :class="props.compact
                            ? '-mx-4 -mb-4 pt-4 md:-mx-6 md:-mb-6'
                            : '-mx-8 -mb-8 pt-8'"
                    >
                        <footer
                            class="bg-surface border-t border-outline-variant/30 flex items-center justify-between text-label-md text-text-muted"
                            :class="props.compact ? 'px-4 py-3 md:px-6' : 'px-8 py-3'"
                        >
                            <span>© {{ currentYear }} UPY Language Center</span>
                            <span v-if="appVersion">v{{ appVersion }}</span>
                        </footer>
                    </div>
                </div>
            </div>
            <ScrollToTop container=".dashboard-scroll-area" :bottom-threshold="96" />
        </main>
        <MobileNav />
        <ConfirmDialog />
    </div>
</template>
