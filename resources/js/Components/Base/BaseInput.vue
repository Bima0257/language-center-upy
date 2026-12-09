<script setup>
import { computed, onMounted, ref } from 'vue';
import { IconEye, IconEyeOff } from '@tabler/icons-vue';
import BaseIconButton from './BaseIconButton.vue';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    error: { type: Boolean, default: false },
    type: { type: String, default: 'text' },
    passwordToggle: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
    leadingIcon: { type: [Object, Function], default: null },
});

const model = defineModel({
    type: String,
    default: '',
});

const input = ref(null);
const showPassword = ref(false);

const focusClass = computed(() =>
    props.error ? 'focus:border-error-red' : 'focus:border-secondary',
);

const sizeClasses = computed(() => (
    props.size === 'sm'
        ? 'h-11 rounded-lg text-[16px] sm:text-[14px]'
        : 'py-3 rounded-2xl text-body-md'
));

const paddingClasses = computed(() => {
    if (props.leadingIcon) {
        return props.size === 'sm' ? 'pl-10 pr-3.5' : 'pl-10 pr-4';
    }

    return props.size === 'sm' ? 'px-3.5' : 'px-4';
});

const inputType = computed(() => (
    props.passwordToggle && showPassword.value ? 'text' : props.type
));

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

function togglePassword() {
    showPassword.value = !showPassword.value;
    input.value?.focus();
}

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <div class="relative">
        <component
            v-if="leadingIcon"
            :is="leadingIcon"
            :size="18"
            class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-muted"
            aria-hidden="true"
        />
        <input
            v-bind="$attrs"
            v-model="model"
            ref="input"
            :type="inputType"
            class="w-full bg-surface-container-lowest border border-outline-variant text-text-body focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-all disabled:opacity-50 disabled:cursor-not-allowed aria-invalid:border-error-red aria-invalid:focus:border-error-red"
            :class="[sizeClasses, paddingClasses, focusClass, passwordToggle ? 'pr-12' : '']"
        />

        <BaseIconButton
            v-if="passwordToggle"
            type="button"
            :size="28"
            class="absolute right-3 top-1/2 -translate-y-1/2"
            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
            :title="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
            @click="togglePassword"
        >
            <IconEye v-if="!showPassword" :size="18" />
            <IconEyeOff v-else :size="18" />
        </BaseIconButton>
    </div>
</template>
