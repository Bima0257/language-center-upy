<script setup>
import { computed } from 'vue';

const props = defineProps({
    size: { type: [String, Number], default: 36 },
    variant: { type: String, default: 'ghost' },
    active: { type: Boolean, default: false },
    type: { type: String, default: 'button' },
});

const variantClasses = {
    ghost: 'text-text-muted hover:bg-surface-container-low hover:text-text-heading',
    'ghost-danger': 'text-text-muted hover:bg-error-container/40 hover:text-error-red',
    outline: 'border border-surface-container-high bg-surface-white text-text-body hover:bg-surface-container-low',
    danger: 'border border-error-red/20 bg-error-container/30 text-error-red hover:bg-error-container/60',
    toolbar: 'text-text-body hover:bg-surface-container-highest',
    selectable: 'text-text-muted hover:bg-surface-container-high hover:text-text-heading',
};

const activeClasses = {
    ghost: 'bg-primary-container text-on-primary-container hover:bg-primary-container/90',
    outline: 'border border-secondary/40 bg-secondary/10 text-secondary',
    danger: 'bg-error-container text-on-error-container',
    toolbar: 'bg-primary-container text-on-primary-container hover:bg-primary-container/90',
    selectable: 'text-primary hover:bg-primary/10',
};

const classes = computed(() => {
    if (props.active) {
        return activeClasses[props.variant] ?? activeClasses.ghost;
    }

    return variantClasses[props.variant] ?? variantClasses.ghost;
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex shrink-0 items-center justify-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-40"
        :class="classes"
        :style="{ width: `${size}px`, height: `${size}px` }"
    >
        <slot />
    </button>
</template>
