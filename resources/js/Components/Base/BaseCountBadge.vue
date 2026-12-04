<script setup>
import { computed } from 'vue';

const props = defineProps({
    count: { type: Number, default: 0 },
    tone: { type: String, default: 'soft' },
});

const toneClasses = {
    success: 'bg-on-success text-success',
    soft: 'bg-surface-container-high text-text-heading',
    brand: 'bg-secondary text-on-secondary',
};

const classes = computed(() => toneClasses[props.tone] ?? toneClasses.soft);
const display = computed(() => (props.count > 99 ? '99+' : String(props.count)));
const textSizeClass = computed(() => (props.count > 99 ? 'text-[10px]' : 'text-[11px]'));
</script>

<template>
    <span
        class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full font-bold leading-none tabular-nums"
        :class="[classes, textSizeClass]"
    >
        <span class="translate-y-px">{{ display }}</span>
    </span>
</template>
