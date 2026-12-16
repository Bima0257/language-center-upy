<script setup>
import { computed, ref, watch } from "vue";

const props = defineProps({
    src: { type: String, default: null },
    fallbackSrc: { type: String, default: null },
    name: { type: String, default: "" },
    size: { type: [String, Number], default: 40 },
    variant: { type: String, default: "pastel" },
    initialsClass: { type: String, default: "text-body-md" },
});

const gambarGagal = ref(false);
const gambarSrc = computed(() => {
    if (!props.src || gambarGagal.value) return props.fallbackSrc || null;

    return props.src;
});

watch(() => props.src, () => {
    gambarGagal.value = false;
});

function tanganiError() {
    if (props.fallbackSrc) {
        gambarGagal.value = true;
    }
}

function tanganiLoad(event) {
    const gambar = event.target;

    if (props.fallbackSrc && (gambar.naturalWidth <= 1 || gambar.naturalHeight <= 1)) {
        gambarGagal.value = true;
    }
}

const variantClasses = {
    pastel: "bg-pastel-purple text-text-heading",
    neutral: "bg-surface-container text-text-heading",
};

const initials = computed(() =>
    props.name
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join(""),
);
</script>

<template>
    <span
        class="inline-flex items-center justify-center rounded-full overflow-hidden font-semibold shrink-0"
        :class="variantClasses[variant]"
        :style="{ width: `${size}px`, height: `${size}px` }"
    >
        <img
            v-if="gambarSrc"
            :src="gambarSrc"
            :alt="name"
            class="w-full h-full object-cover"
            @load="tanganiLoad"
            @error="tanganiError"
        />
        <span v-else :class="initialsClass">{{ initials }}</span>
    </span>
</template>
