<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
});

const TRACK_WIDTH = 56;
const SCROLL_STORAGE_KEY = 'dasbor:menu-utama-scroll';

const gridRef = ref(null);
const showIndicator = ref(false);
const thumbWidth = ref(TRACK_WIDTH);
const thumbOffset = ref(0);

let rafId = null;
let resizeObserver = null;

const thumbStyle = computed(() => ({
    width: `${thumbWidth.value}px`,
    transform: `translate3d(${thumbOffset.value}px, 0, 0)`,
}));

function perbaruiIndikator() {
    const grid = gridRef.value;
    if (!grid) return;

    const maxScroll = Math.max(0, grid.scrollWidth - grid.clientWidth);
    showIndicator.value = maxScroll > 0;

    if (maxScroll <= 0) {
        thumbWidth.value = TRACK_WIDTH;
        thumbOffset.value = 0;

        return;
    }

    const progress = Math.min(1, Math.max(0, grid.scrollLeft / maxScroll));
    const lebar = Math.min(TRACK_WIDTH, Math.max(0, (grid.clientWidth / grid.scrollWidth) * TRACK_WIDTH));
    const maksOffset = Math.max(0, TRACK_WIDTH - lebar);

    thumbWidth.value = lebar;
    thumbOffset.value = progress * maksOffset;
}

function onScroll() {
    if (rafId !== null) return;

    rafId = window.requestAnimationFrame(() => {
        rafId = null;
        perbaruiIndikator();

        if (gridRef.value) {
            try {
                window.sessionStorage.setItem(SCROLL_STORAGE_KEY, String(gridRef.value.scrollLeft));
            } catch {
                // sessionStorage dapat diblokir; scroll tetap berjalan tanpa persistensi.
            }
        }
    });
}

async function pulihkanPosisiScroll() {
    await nextTick();

    const grid = gridRef.value;
    if (!grid) return;

    try {
        const tersimpan = Number(window.sessionStorage.getItem(SCROLL_STORAGE_KEY));
        if (Number.isFinite(tersimpan) && tersimpan > 0) {
            grid.scrollLeft = tersimpan;
        }
    } catch {
        // Abaikan jika sessionStorage tidak tersedia.
    }

    perbaruiIndikator();
}

watch(() => props.items.length, () => {
    pulihkanPosisiScroll();
});

onMounted(async () => {
    const grid = gridRef.value;

    if (grid) {
        grid.addEventListener('scroll', onScroll, { passive: true });
    }

    await pulihkanPosisiScroll();

    if (typeof ResizeObserver !== 'undefined' && grid) {
        resizeObserver = new ResizeObserver(() => perbaruiIndikator());
        resizeObserver.observe(grid);
    }

    window.addEventListener('resize', perbaruiIndikator);
});

onUnmounted(() => {
    if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
        rafId = null;
    }

    gridRef.value?.removeEventListener('scroll', onScroll);
    resizeObserver?.disconnect();
    window.removeEventListener('resize', perbaruiIndikator);
});
</script>

<template>
    <section v-if="items.length" class="w-full">
        <div class="rounded-2xl border border-outline-variant/30 bg-surface-white p-4">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-title-lg font-bold text-text-heading">Menu Utama</h2>
            </div>

            <nav aria-label="Menu utama">
                <ul ref="gridRef" class="quick-action-grid">
                    <li
                        v-for="item in items"
                        :key="item.id"
                        class="quick-action-item"
                    >
                        <Link
                            :href="route(item.route)"
                            class="group flex min-h-[84px] w-full flex-col items-center gap-1.5 rounded-xl px-1 py-1 text-center transition-all duration-150 hover:bg-surface-container-low active:scale-[0.97] active:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 motion-reduce:transform-none"
                        >
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-container/10 text-primary transition-colors duration-150 group-hover:bg-primary-container/15 dark:bg-surface-container-high dark:text-text-heading"
                                aria-hidden="true"
                            >
                                <component :is="item.icon" :size="24" stroke="1.5" />
                            </span>
                            <span class="line-clamp-2 max-w-full break-words text-[10px] font-medium leading-[1.4] text-text-heading sm:text-[11px]">
                                {{ item.label }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </nav>

            <div v-if="showIndicator" class="mt-4 flex justify-center" aria-hidden="true">
                <div class="relative h-1.5 w-14 overflow-hidden rounded-full bg-outline-variant/40">
                    <div
                        class="absolute left-0 top-0 h-full rounded-full bg-primary transition-transform duration-75 ease-out motion-reduce:transition-none"
                        :style="thumbStyle"
                    ></div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.quick-action-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    grid-template-rows: repeat(2, auto);
    grid-auto-flow: row;
    column-gap: 8px;
    row-gap: 16px;
    margin: 0;
    padding: 0;
    list-style: none;
    overflow-x: hidden;
    overflow-y: hidden;
}

.quick-action-item {
    margin: 0;
    min-width: 0;
}
</style>
