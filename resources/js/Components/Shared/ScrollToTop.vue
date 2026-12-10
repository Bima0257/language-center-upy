<script setup>
import { IconArrowUp } from '@tabler/icons-vue';
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    inline: { type: Boolean, default: false },
    container: { type: String, default: '' },
    dockSelector: { type: String, default: '' },
    threshold: { type: Number, default: 200 },
    bottomThreshold: { type: Number, default: 0 },
});

const visible = ref(false);
const isDesktop = ref(false);
const dockBottom = ref(null);
let containerEl = null;
let dockElement = null;

function updateDockPosition() {
    if (!dockElement) {
        dockBottom.value = null;

        return;
    }

    const naturalBottom = props.inline ? 24 : 96;
    const containerBottom = containerEl
        ? containerEl.getBoundingClientRect().bottom
        : window.innerHeight;
    const dockTop = dockElement.getBoundingClientRect().top;

    dockBottom.value = Math.max(naturalBottom, containerBottom - dockTop - 22);
}

function updateVisibility() {
    const scrollTop = containerEl ? containerEl.scrollTop : window.scrollY;
    const viewportHeight = containerEl ? containerEl.clientHeight : window.innerHeight;
    const scrollHeight = containerEl ? containerEl.scrollHeight : document.documentElement.scrollHeight;
    const distanceFromBottom = scrollHeight - scrollTop - viewportHeight;
    const canHideAtBottom = dockElement === null && distanceFromBottom <= props.bottomThreshold;

    visible.value = scrollTop > props.threshold && !canHideAtBottom;
}

function onScroll() {
    updateDockPosition();
    updateVisibility();
}

function onResize() {
    isDesktop.value = window.innerWidth >= 768;
    updateDockPosition();
    updateVisibility();
}

function scrollToTop() {
    if (containerEl) {
        containerEl.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

onMounted(() => {
    isDesktop.value = window.innerWidth >= 768;
    window.addEventListener('resize', onResize);

    containerEl = props.container ? document.querySelector(props.container) : null;
    dockElement = props.dockSelector ? document.querySelector(props.dockSelector) : null;

    if (containerEl) {
        containerEl.addEventListener('scroll', onScroll);
    } else {
        window.addEventListener('scroll', onScroll);
    }

    updateDockPosition();
    updateVisibility();
});

onUnmounted(() => {
    if (containerEl) containerEl.removeEventListener('scroll', onScroll);
    else window.removeEventListener('scroll', onScroll);

    window.removeEventListener('resize', onResize);
});
</script>

<template>
    <Transition name="fade">
        <button v-if="visible" @click="scrollToTop"
                :style="dockBottom !== null ? { bottom: `${dockBottom}px` } : undefined"
                :class="inline
                     ? 'absolute bottom-6 right-6 md:right-20 w-11 h-11 bg-accent text-on-accent rounded-full shadow-lg flex items-center justify-center hover:bg-accent/90 transition-colors z-40'
                    : container
                         ? 'absolute bottom-20 right-4 md:bottom-6 md:right-6 w-11 h-11 bg-accent text-on-accent rounded-full shadow-lg flex items-center justify-center hover:bg-accent/90 transition-colors z-40'
                         : 'fixed bottom-24 right-6 md:right-10 w-11 h-11 bg-accent text-on-accent rounded-full shadow-lg flex items-center justify-center hover:bg-accent/90 transition-colors z-40'">
            <IconArrowUp :size="22" stroke="2" />
        </button>
    </Transition>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from, .fade-leave-to {
    opacity: 0;
}
</style>
