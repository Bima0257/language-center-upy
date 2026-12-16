<script setup>
import { Link, router, usePage } from "@inertiajs/vue3";
import { IconMenu2, IconSearch, IconSun, IconMoon, IconSettings, IconLogout } from "@tabler/icons-vue";
import { computed, ref, watch, onMounted, onUnmounted } from "vue";
import { useTheme } from "@/Composables/useTheme";
import { getNav, searchNavMenus } from "@/Composables/useNav";
import { FOTO_PROFIL_DEFAULT, fotoProfilUrl } from "@/constants/profil";
import NotificationMenu from "@/Layouts/Dasbor/Components/NotificationMenu.vue";

defineEmits(["toggle-sidebar", "open-mobile-sidebar"]);

const page = usePage();
const nav = getNav(
    page.props.auth?.roles || [],
    page.props.auth?.permissions || [],
    page.props.auth?.portal || null,
);

const isAdminPortal = computed(() => {
    const portal = page.props.auth?.portal;

    if (portal) return portal === "admin";

    const roles = page.props.auth?.roles || [];

    return roles.includes("admin") || roles.includes("superadmin");
});

const accountOpen = ref(false);
const kataKunci = ref("");
const searchOpen = ref(false);
const searchFocused = ref(false);
const activeIndex = ref(0);
const searchInput = ref(null);

const hasilPencarian = computed(() => searchNavMenus(nav, kataKunci.value));

watch(kataKunci, () => {
    activeIndex.value = 0;
    searchOpen.value = kataKunci.value.trim().length > 0;
});

function toggleAccount() {
    accountOpen.value = !accountOpen.value;
}

function closeAccount() {
    accountOpen.value = false;
}

function bukaPencarian() {
    if (kataKunci.value.trim()) {
        searchOpen.value = true;
    }
}

function onSearchFocus() {
    searchFocused.value = true;
    bukaPencarian();
}

function pilihMenu(menu) {
    if (!menu) return;

    searchOpen.value = false;
    kataKunci.value = "";
    activeIndex.value = 0;

    router.visit(route(menu.route));
}

function onSearchKeydown(event) {
    if (event.key === "ArrowDown") {
        event.preventDefault();

        if (!searchOpen.value && kataKunci.value.trim()) {
            searchOpen.value = true;
            return;
        }

        const total = hasilPencarian.value.length;
        if (total > 0) {
            activeIndex.value = (activeIndex.value + 1) % total;
        }
        return;
    }

    if (event.key === "ArrowUp") {
        event.preventDefault();

        const total = hasilPencarian.value.length;
        if (total > 0) {
            activeIndex.value = (activeIndex.value - 1 + total) % total;
        }
        return;
    }

    if (event.key === "Enter") {
        const menu = hasilPencarian.value[activeIndex.value];

        if (searchOpen.value && menu) {
            event.preventDefault();
            pilihMenu(menu);
        }
        return;
    }

    if (event.key === "Escape") {
        event.preventDefault();
        searchOpen.value = false;
        searchInput.value?.blur();
    }
}

function onGlobalKeydown(event) {
    if (!(event.ctrlKey || event.metaKey) || event.altKey || event.key.toLowerCase() !== "f") {
        return;
    }

    const input = searchInput.value;
    if (!input || input.offsetParent === null) return;

    event.preventDefault();
    input.focus();
    bukaPencarian();
}

function onDocumentClick(event) {
    if (!event.target.closest("[data-account-menu]")) {
        accountOpen.value = false;
    }

    if (!event.target.closest("[data-menu-search]")) {
        searchOpen.value = false;
    }
}

function onEscape(event) {
    if (event.key === "Escape") {
        accountOpen.value = false;
        searchOpen.value = false;
    }
}

const { isDark, toggleTheme } = useTheme();

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onEscape);
    document.addEventListener('keydown', onGlobalKeydown);
});

onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onEscape);
    document.removeEventListener('keydown', onGlobalKeydown);
});
</script>

<template>
    <header
        class="relative z-10 flex shrink-0 justify-between items-center w-full px-4 py-3 sm:px-6 md:px-8 bg-surface-white dark:bg-surface-container-lowest border-b border-outline-variant/50 dark:border-outline-variant/70 shadow-standard dark:shadow-none"
    >
        <div class="flex items-center gap-3 sm:gap-4">
            <button
                v-if="isAdminPortal"
                type="button"
                @click="$emit('open-mobile-sidebar')"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-text-body transition-colors hover:bg-surface-container-low dark:hover:bg-surface-container md:hidden"
                title="Buka menu navigasi"
                aria-label="Buka menu navigasi"
            >
                <IconMenu2 :size="22" stroke="1.5" />
            </button>
            <Link
                :href="route('dasbor')"
                class="flex items-center md:hidden"
                aria-label="Ke Dasbor"
            >
                <img
                    src="/assets/image/brand/logo-upy.png"
                    alt="UPY Language Test"
                    class="h-9 w-9 object-contain"
                />
            </Link>
            <button
                @click="$emit('toggle-sidebar')"
                class="hidden md:flex w-10 h-10 items-center justify-center text-text-body hover:bg-surface-container-low dark:hover:bg-surface-container rounded-full transition-colors font-semibold"
                title="Ciutkan / perluas sidebar"
            >
                <IconMenu2 :size="22" stroke="1.5" />
            </button>
            <div class="relative hidden lg:block" data-menu-search>
                <IconSearch
                    class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-text-muted"
                    :size="18"
                />
                <input
                    ref="searchInput"
                    v-model="kataKunci"
                    class="bg-surface-container-low dark:bg-surface-container border-none rounded-full py-2.5 pl-12 w-72 text-text-body text-body-md focus:ring-2 focus:ring-primary/10 placeholder:text-text-muted"
                    :class="searchFocused || kataKunci ? 'pr-5' : 'pr-20'"
                    placeholder="Cari..."
                    type="text"
                    autocomplete="off"
                    aria-label="Cari"
                    :aria-expanded="searchOpen"
                    aria-controls="menu-search-results"
                    @focus="onSearchFocus"
                    @blur="searchFocused = false"
                    @keydown="onSearchKeydown"
                />
                <span
                    v-if="!searchFocused && !kataKunci"
                    class="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 items-center gap-1 xl:flex"
                    aria-hidden="true"
                >
                    <kbd
                        class="inline-flex h-5 min-w-5 items-center justify-center rounded-md border border-outline-variant/60 bg-surface-white px-1.5 font-sans text-[10px] font-semibold leading-none text-text-muted shadow-xs dark:bg-surface-container"
                    >
                        Ctrl
                    </kbd>
                    <kbd
                        class="inline-flex h-5 min-w-5 items-center justify-center rounded-md border border-outline-variant/60 bg-surface-white px-1.5 font-sans text-[10px] font-semibold leading-none text-text-muted shadow-xs dark:bg-surface-container"
                    >
                        F
                    </kbd>
                </span>

                <Transition
                    enter-active-class="transition duration-100 ease-out"
                    enter-from-class="transform scale-95 opacity-0"
                    enter-to-class="transform scale-100 opacity-100"
                    leave-active-class="transition duration-75 ease-in"
                    leave-from-class="transform scale-100 opacity-100"
                    leave-to-class="transform scale-95 opacity-0"
                >
                    <div
                        v-show="searchOpen"
                        id="menu-search-results"
                        class="absolute left-0 right-0 z-50 mt-2 overflow-hidden rounded-2xl border border-outline-variant bg-surface-white shadow-soft dark:border-outline-variant/60 dark:bg-surface-container-low"
                        role="listbox"
                    >
                        <div
                            v-if="hasilPencarian.length === 0"
                            class="px-4 py-5 text-center text-label-md text-text-muted"
                        >
                            Tidak ada hasil ditemukan.
                        </div>

                        <div
                            v-else
                            class="max-h-80 overflow-y-auto overscroll-y-contain py-1 app-scrollbar"
                        >
                            <button
                                v-for="(menu, index) in hasilPencarian"
                                :key="menu.route"
                                type="button"
                                role="option"
                                :aria-selected="index === activeIndex"
                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left transition-colors"
                                :class="
                                    index === activeIndex
                                        ? 'bg-primary-container/10'
                                        : 'hover:bg-surface-container-low'
                                "
                                @mouseenter="activeIndex = index"
                                @click="pilihMenu(menu)"
                            >
                                <BaseIconBadge :size="32">
                                    <component :is="menu.icon || IconSearch" :size="17" stroke="1.5" />
                                </BaseIconBadge>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-body-md font-semibold text-text-heading">
                                        {{ menu.label }}
                                    </span>
                                    <span
                                        v-if="menu.group"
                                        class="block truncate text-[11px] text-text-muted"
                                    >
                                        {{ menu.group }}
                                    </span>
                                </span>
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </div>
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-1.5 sm:gap-2 md:gap-4">
                <NotificationMenu />
                <button @click="toggleTheme"
                        class="w-10 h-10 flex items-center justify-center text-text-body hover:bg-surface-container-low dark:hover:bg-surface-container rounded-full transition-colors font-semibold"
                        :title="isDark ? 'Mode Terang' : 'Mode Gelap'">
                    <IconSun v-if="isDark" :size="20" class="transition-transform hover:rotate-90" />
                    <IconMoon v-else :size="20" class="transition-transform hover:rotate-12" />
                </button>
                <div class="relative" data-account-menu>
                    <button
                        @click="toggleAccount"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full p-0 transition-all font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40"
                        :class="accountOpen ? 'ring-2 ring-secondary/40' : ''"
                        title="Menu akun"
                    >
                        <BaseAvatar
                            variant="neutral"
                            :src="fotoProfilUrl($page.props.auth.user.foto)"
                            :fallback-src="FOTO_PROFIL_DEFAULT"
                            :name="$page.props.auth.user.name"
                            :size="40"
                            class="border-2 border-outline-variant cursor-pointer"
                        />
                    </button>
                    <Transition
                        enter-active-class="transition duration-100 ease-out"
                        enter-from-class="transform scale-95 opacity-0"
                        enter-to-class="transform scale-100 opacity-100"
                        leave-active-class="transition duration-75 ease-in"
                        leave-from-class="transform scale-100 opacity-100"
                        leave-to-class="transform scale-95 opacity-0"
                    >
                        <div
                            v-show="accountOpen"
                            class="absolute right-0 z-50 mt-2 w-64 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl bg-surface-white border border-outline-variant shadow-soft"
                        >
                            <div class="px-4 py-3 border-b border-outline-variant/30">
                                <p class="text-body-md font-semibold text-text-heading truncate">{{ $page.props.auth.user.name }}</p>
                                <p class="text-label-md text-text-muted truncate">{{ $page.props.auth.user.email }}</p>
                            </div>
                            <div class="py-1.5">
                                <Link
                                    :href="route('profile.edit')"
                                    @click="closeAccount"
                                    class="flex items-center gap-3 px-4 py-2.5 text-body-md text-text-body hover:bg-surface-container-low transition-colors"
                                >
                                    <IconSettings :size="18" class="text-text-muted" /> Profil
                                </Link>
                                <Link
                                    :href="route('logout')"
                                    method="post"
                                    as="button"
                                    class="flex w-full items-center gap-3 px-4 py-2.5 text-body-md text-error-red hover:bg-error-red/5 transition-colors font-semibold"
                                >
                                    <IconLogout :size="18" /> Keluar
                                </Link>
                            </div>
                        </div>
                    </Transition>
                </div>
            </div>
        </div>
    </header>
</template>
