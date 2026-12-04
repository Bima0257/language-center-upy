<script setup>
import { computed } from 'vue';

const props = defineProps({
    size: { type: [String, Number], default: 40 },
    variant: { type: String, default: 'pastel' },
});

const variantClasses = {
    pastel: 'bg-icon-container text-icon-pastel',
    warning: 'bg-warning-container text-warning',
    solid: 'bg-secondary text-on-secondary',
    'on-primary': 'bg-on-primary-container/20 text-on-primary-container/80',
};

const classes = computed(() => variantClasses[props.variant] ?? variantClasses.pastel);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center rounded-full"
        :class="classes"
        :style="{ width: `${size}px`, height: `${size}px` }"
    >
        <slot />
    </span>
</template>
