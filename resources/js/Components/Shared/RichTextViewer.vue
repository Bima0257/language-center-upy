<script setup>
import { computed } from 'vue';
import DOMPurify from 'dompurify';

const props = defineProps({
    content: { type: String, default: '' },
    clamp: { type: Number, default: 0 },
    variant: { type: String, default: 'body' },
});

const sanitized = computed(() => DOMPurify.sanitize(props.content || ''));

const variantClass = computed(() => {
    if (props.variant === 'title') {
        return 'text-text-heading [&_p]:mb-0 [&_h1]:mb-0 [&_h2]:mb-0 [&_h3]:mb-0 [&_ul]:mb-0 [&_ol]:mb-0';
    }

    if (props.variant === 'muted') {
        return 'text-text-muted';
    }

    return 'text-text-body';
});

const clampClass = computed(() => {
    const map = { 1: 'line-clamp-1', 2: 'line-clamp-2', 3: 'line-clamp-3', 4: 'line-clamp-4', 5: 'line-clamp-5', 6: 'line-clamp-6' };
    return map[props.clamp] || '';
});
</script>

<template>
    <div class="rich-text-content"
         :class="[variantClass, clampClass]"
         v-html="sanitized"></div>
</template>
