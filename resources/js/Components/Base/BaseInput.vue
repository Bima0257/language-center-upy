<script setup>
import { computed, onMounted, ref } from 'vue';
import { IconEye, IconEyeOff } from '@tabler/icons-vue';
import BaseIconButton from './BaseIconButton.vue';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    error: { type: Boolean, default: false },
    type: { type: String, default: 'text' },
    passwordToggle: { type: Boolean, default: false },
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
        <input
            v-bind="$attrs"
            v-model="model"
            ref="input"
            :type="inputType"
            class="w-full px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
            :class="[focusClass, passwordToggle ? 'pr-12' : '']"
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
