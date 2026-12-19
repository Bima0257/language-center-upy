<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import {
    IconArrowLeft,
    IconArrowRight,
    IconCircleCheck,
    IconFlag,
    IconMap,
} from '@tabler/icons-vue';

const props = defineProps({
    mode: { type: String, default: 'exam' },
    currentQuestionIndex: { type: Number, default: 0 },
    jumlahSoal: { type: Number, default: 0 },
    currentQuestions: { type: Array, default: () => [] },
    answers: { type: Object, default: () => ({}) },
    isLastSection: { type: Boolean, default: false },
    allAnswered: { type: Boolean, default: false },
    isFinishing: { type: Boolean, default: false },
    currentNumber: { type: Number, default: 0 },
    sectionNumberStart: { type: Number, default: 1 },
    answeredNumbers: { type: Array, default: () => [] },
    firstNumber: { type: Number, default: 0 },
    lastNumber: { type: Number, default: 0 },
    canGoPrev: { type: Boolean, default: false },
    isLastStep: { type: Boolean, default: false },
    visibleNumbers: { type: Array, default: () => [] },
    stripAnim: { type: String, default: 'strip-none' },
    keyboardDisabled: { type: Boolean, default: false },
});

const emit = defineEmits([
    'navigate',
    'previous',
    'next',
    'select-number',
    'submit',
    'finish-section',
    'show-grid',
]);

const isDemo = computed(() => props.mode === 'demo');

const finishLabel = computed(() => (
    props.isLastSection ? 'Finish' : 'Finish Section'
));

const finishDisabled = computed(() => (
    !props.allAnswered || props.isFinishing
));

const finishTitle = computed(() => {
    if (!props.allAnswered) return 'All questions in this section must be answered.';

    if (props.isLastSection) return 'Finish Examination';

    return 'Finish this section.';
});

const prevDisabled = computed(() => (
    isDemo.value ? !props.canGoPrev : props.currentQuestionIndex <= 0
));

const showNext = computed(() => (
    isDemo.value || props.currentQuestionIndex < props.jumlahSoal - 1
));

const nextLabel = computed(() => (
    isDemo.value && props.isLastStep ? 'Finish' : 'Next'
));

const navigationItems = computed(() => {
    if (!isDemo.value) {
        return props.visibleNumbers.map((value) => ({
            type: 'number',
            value,
            label: props.sectionNumberStart + value,
        }));
    }

    const visible = [...props.visibleNumbers];

    if (visible.length === 0) return [];

    const total = props.lastNumber - props.firstNumber + 1;

    if (total <= 7) {
        return visible.map((value) => ({
            type: 'number',
            value,
            label: value,
        }));
    }

    const items = [];
    const hasFirst = visible.includes(props.firstNumber);
    const hasLast = visible.includes(props.lastNumber);

    if (!hasFirst) items.push({ type: 'ellipsis', value: 'start' });

    items.push(...visible.map((value) => ({
        type: 'number',
        value,
        label: value,
    })));

    if (!hasLast) items.push({ type: 'ellipsis', value: 'end' });

    return items;
});

function itemKey(item) {
    return item.type === 'number' ? `number-${item.value}` : `ellipsis-${item.value}`;
}

function isCurrent(item) {
    if (item.type !== 'number') return false;

    return isDemo.value
        ? item.value === props.currentNumber
        : item.value === props.currentQuestionIndex;
}

function isAnswered(item) {
    if (item.type !== 'number') return false;

    if (isDemo.value) {
        return props.answeredNumbers.includes(item.value);
    }

    return sudahDijawab(props.currentQuestions[item.value]?.id);
}

function pilihNomor(item) {
    if (item.type !== 'number') return;

    if (isDemo.value) {
        emit('select-number', item.value);

        return;
    }

    emit('navigate', item.value);
}

function sudahDijawab(soalId) {
    const nilai = props.answers[soalId];

    return nilai !== undefined && nilai !== null && String(nilai).trim() !== '';
}

function previous() {
    if (isDemo.value) {
        emit('previous');

        return;
    }

    emit('navigate', props.currentQuestionIndex - 1);
}

function next() {
    if (isDemo.value) {
        emit('next');

        return;
    }

    if (!showNext.value) return;

    emit('navigate', props.currentQuestionIndex + 1);
}

function onBeforeLeaveStrip(el) {
    el.style.left = `${el.offsetLeft}px`;
    el.style.top = `${el.offsetTop}px`;
}

function handleKeydown(event) {
    if (props.keyboardDisabled) return;
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;

    const target = event.target;

    if (
        target instanceof HTMLElement
        && (
            target.isContentEditable
            || target.closest('input, textarea, select, audio, [contenteditable="true"]')
        )
    ) {
        return;
    }

    if (event.key === 'ArrowLeft') {
        if (prevDisabled.value) return;

        event.preventDefault();
        previous();
        return;
    }

    if (event.key === 'ArrowRight') {
        if (!showNext.value) return;

        event.preventDefault();
        next();
    }
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div class="exam-question-navigation w-full max-w-full min-w-0 shrink-0 border-t px-2 py-1.5 sm:px-4 sm:py-2">
        <div
            class="mx-auto flex w-full max-w-[1480px] min-w-0 flex-col gap-1 sm:grid sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,1fr)] sm:items-center sm:gap-2"
        >
            <div class="order-1 flex w-full min-w-0 max-w-full items-center justify-center gap-1 sm:order-none sm:col-start-2 sm:gap-1">
                <button
                    type="button"
                    aria-label="Previous Question"
                    aria-keyshortcuts="ArrowLeft"
                    title="Previous Question (←)"
                    @click="previous"
                    :disabled="prevDisabled"
                    class="exam-footer-next flex h-10 w-10 shrink-0 items-center justify-center gap-1 rounded-full bg-primary px-0 text-xs font-semibold text-on-primary transition-all hover:bg-primary/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 disabled:cursor-not-allowed disabled:opacity-40 sm:h-9 sm:w-auto sm:min-w-[88px] sm:px-1.5 sm:text-xs"
                >
                    <IconArrowLeft :size="13" />
                    <span class="hidden sm:inline">Prev</span>
                </button>

                <TransitionGroup
                    :name="stripAnim"
                    tag="div"
                    class="exam-number-strip relative flex min-w-0 max-w-[60vw] flex-1 items-center justify-center gap-1 overflow-x-auto py-1 sm:max-w-[420px] sm:gap-2"
                    @before-leave="onBeforeLeaveStrip"
                >
                    <template v-for="item in navigationItems" :key="itemKey(item)">
                        <button
                            v-if="item.type === 'number'"
                            type="button"
                            :aria-label="`Go to Question ${item.label}`"
                            :aria-current="isCurrent(item) ? 'step' : undefined"
                            @click="pilihNomor(item)"
                            class="exam-number-button flex h-8 w-8 shrink-0 items-center justify-center rounded-full border text-xs font-semibold transition-all duration-150 motion-reduce:transition-none sm:h-9 sm:w-9"
                            :class="[
                                isCurrent(item)
                                    ? 'bg-primary text-on-primary border-2 border-primary shadow-xs'
                                    : isAnswered(item)
                                        ? 'bg-secondary/10 text-secondary hover:bg-secondary/20'
                                        : 'bg-surface-container-lowest text-text-muted hover:bg-surface-container-highest'
                            ]"
                        >
                            {{ item.label }}
                        </button>
                        <span
                            v-else
                            class="exam-ellipsis flex h-8 shrink-0 items-center px-1 text-sm font-bold text-text-heading sm:h-9"
                            aria-hidden="true"
                        >
                            ...
                        </span>
                    </template>
                </TransitionGroup>

                <button
                    v-if="showNext"
                    type="button"
                    :aria-label="nextLabel === 'Finish' ? 'Finish examination preview' : 'Next Question'"
                    aria-keyshortcuts="ArrowRight"
                    :title="nextLabel === 'Finish' ? 'Finish examination preview' : 'Next Question (→)'"
                    @click="next"
                    class="exam-footer-next flex h-10 w-10 shrink-0 items-center justify-center gap-1 rounded-full bg-primary px-0 text-xs font-semibold text-on-primary transition-all hover:bg-primary/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 active:scale-95 motion-reduce:transition-none disabled:cursor-not-allowed disabled:opacity-40 sm:h-9 sm:w-auto sm:min-w-[80px] sm:px-1.5 sm:text-xs"
                >
                    <span class="hidden sm:inline">{{ nextLabel }}</span>
                    <IconArrowRight :size="13" />
                </button>
            </div>

            <div class="order-2 flex max-w-full min-w-0 shrink-0 flex-wrap items-center justify-end gap-1 sm:order-none sm:col-start-3 sm:row-start-1 sm:justify-self-end sm:gap-2">
                <button
                    type="button"
                    aria-label="Open Question Map"
                    title="Question Map"
                    @click="emit('show-grid')"
                    class="exam-map-button flex h-10 w-10 shrink-0 items-center gap-2 rounded-full border border-primary bg-primary text-on-primary transition-all hover:bg-primary/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 disabled:cursor-not-allowed disabled:opacity-40 md:w-auto md:min-w-[108px] md:px-3 font-semibold"
                >
                    <IconMap :size="16" />
                    <span class="hidden md:inline">Question Map</span>
                </button>
                <button
                    v-if="!isDemo"
                    type="button"
                    :aria-label="isLastSection ? 'Finish Examination' : 'Finish Section'"
                    :title="finishTitle"
                    :disabled="finishDisabled"
                    @click="isLastSection ? emit('submit') : emit('finish-section')"
                    class="exam-finish-button flex h-10 w-10 shrink-0 items-center justify-center gap-1.5 rounded-full px-0 text-xs font-semibold transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/50 active:scale-95 motion-reduce:transition-none disabled:cursor-not-allowed disabled:opacity-40 sm:h-9 sm:w-auto sm:px-3"
                    :class="
                        finishDisabled
                            ? 'border border-outline-variant bg-surface-white text-text-muted'
                            : isLastSection
                                ? 'bg-accent text-on-accent hover:bg-accent/90'
                                : 'border border-primary bg-surface-white text-primary hover:bg-primary/5'
                    "
                >
                    <IconCircleCheck v-if="isLastSection" :size="14" />
                    <IconFlag v-else :size="14" />
                    <span class="hidden lg:inline">{{ finishLabel }}</span>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.exam-question-navigation {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 72%,
        transparent
    );
    background-color: var(--color-surface-white);
}

.exam-number-button {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 92%,
        var(--color-text-muted)
    );
}

.exam-number-strip {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

.exam-number-strip::-webkit-scrollbar {
    display: none;
}

.strip-next-move,
.strip-prev-move {
    transition: transform 0.25s ease;
}
.strip-next-enter-active {
    transition: all 0.22s ease-out;
}
.strip-next-leave-active {
    transition: all 0.18s ease-in;
    position: absolute;
}
.strip-next-enter-from {
    opacity: 0;
    transform: translateX(16px) scale(0.85);
}
.strip-next-leave-to {
    opacity: 0;
    transform: translateX(-16px) scale(0.85);
}
.strip-prev-enter-active {
    transition: all 0.22s ease-out;
}
.strip-prev-leave-active {
    transition: all 0.18s ease-in;
    position: absolute;
}
.strip-prev-enter-from {
    opacity: 0;
    transform: translateX(-16px) scale(0.85);
}
.strip-prev-leave-to {
    opacity: 0;
    transform: translateX(16px) scale(0.85);
}
</style>
