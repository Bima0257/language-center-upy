<script setup>
import { computed } from "vue";

const props = defineProps({
    error: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
    leadingIcon: { type: [Object, Function], default: null },
});

defineOptions({ inheritAttrs: false });

const model = defineModel({
    type: String,
    default: "",
});

const focusClass = computed(() =>
    props.error ? "focus:border-error-red" : "focus:border-secondary",
);

const sizeClasses = computed(() => (
    props.size === "sm"
        ? "min-h-[120px] py-3 rounded-lg text-[16px] leading-relaxed sm:text-[14px]"
        : "py-3 rounded-2xl text-body-md"
));

const paddingClasses = computed(() => {
    if (props.leadingIcon) {
        return "pl-10 pr-3.5";
    }

    return props.size === "sm" ? "px-3.5" : "px-4";
});
</script>

<template>
    <div class="relative">
        <component
            v-if="leadingIcon"
            :is="leadingIcon"
            :size="18"
            class="pointer-events-none absolute left-3 top-3 text-text-muted"
            aria-hidden="true"
        />
        <textarea
            v-bind="$attrs"
            v-model="model"
            class="w-full bg-surface-container-lowest border border-outline-variant text-text-body focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
            :class="[sizeClasses, paddingClasses, focusClass]"
        />
    </div>
</template>
