<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useGlobalLoading } from '@/Composables/useGlobalLoading';

const { isVisible, message } = useGlobalLoading();
const dialog = ref(null);
let previouslyFocusedElement = null;

function focusDialog() {
    nextTick(() => {
        dialog.value?.focus({ preventScroll: true });
    });
}

function openDialog() {
    if (!dialog.value || dialog.value.open) return;

    const activeElement = document.activeElement;

    previouslyFocusedElement = activeElement instanceof HTMLElement
        ? activeElement
        : null;

    dialog.value.showModal();
    focusDialog();
}

function closeDialog() {
    if (!dialog.value?.open) return;

    dialog.value.close();

    if (previouslyFocusedElement?.isConnected) {
        previouslyFocusedElement.focus({ preventScroll: true });
    }

    previouslyFocusedElement = null;
}

watch(isVisible, (visible) => {
    if (visible) {
        openDialog();
    } else {
        closeDialog();
    }
});

onMounted(() => {
    if (isVisible.value) openDialog();
});

onBeforeUnmount(closeDialog);
</script>

<template>
    <dialog
        ref="dialog"
        class="global-loading-dialog fixed inset-0 m-0 h-dvh w-dvw max-h-none max-w-none overflow-hidden border-0 bg-surface p-0 text-text-body outline-none"
        tabindex="-1"
        aria-modal="true"
        aria-labelledby="global-loading-title"
        aria-describedby="global-loading-description"
        @cancel.prevent
        @keydown.esc.prevent
    >
        <div class="flex min-h-dvh items-center justify-center px-6 py-8 sm:px-8">
            <div class="flex w-full max-w-sm flex-col items-center text-center">
                <img
                    src="/assets/image/brand/logo-upy.png"
                    alt="Logo UPY Language Test"
                    class="h-20 w-20 object-contain sm:h-24 sm:w-24"
                />
                <h1
                    id="global-loading-title"
                    class="mt-5 text-title-lg font-semibold text-text-heading"
                >
                    UPY Language Test
                </h1>
                <p
                    v-if="message"
                    id="global-loading-message"
                    class="mt-3 text-body-md font-medium text-text-body"
                    role="status"
                    aria-live="polite"
                    lang="en"
                >
                    {{ message }}
                </p>
                <div
                    id="global-loading-description"
                    class="mt-4 flex items-center gap-2"
                    role="status"
                    aria-live="polite"
                    aria-busy="true"
                >
                    <span v-if="!message" class="sr-only">Memproses permintaan, mohon tunggu.</span>
                    <span
                        v-for="dot in 3"
                        :key="dot"
                        class="global-loading-dot h-2 w-2 rounded-full bg-accent"
                        :style="{ animationDelay: `${(dot - 1) * 160}ms` }"
                        aria-hidden="true"
                    ></span>
                </div>
            </div>
        </div>
    </dialog>
</template>

<style scoped>
.global-loading-dialog::backdrop {
    background-color: var(--color-surface);
}

@keyframes global-loading-dot {
    0%,
    60%,
    100% {
        opacity: 0.35;
    }

    30% {
        opacity: 1;
    }
}

.global-loading-dot {
    animation: global-loading-dot 1.2s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
    .global-loading-dot {
        animation: none;
        opacity: 0.75;
    }
}
</style>
