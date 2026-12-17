<script setup>
import { IconLogout } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="md"
        fit-content
        :closeable="false"
        aria-labelledby="exit-tryout-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 pb-0 pt-4 text-center">
                    <BaseIconBadge :size="64" class="mx-auto mb-5">
                        <IconLogout :size="30" stroke="1.5" aria-hidden="true" />
                    </BaseIconBadge>
                    <h2
                        id="exit-tryout-title"
                        class="mb-2 text-headline-md font-bold text-text-heading"
                    >
                        Exit Tryout?
                    </h2>
                    <p class="mb-1 text-body-md text-text-body">
                        Your current tryout will be ended.
                    </p>
                    <p class="mb-6 text-label-md text-text-muted">
                        Your answers will not be scored, and you can start a new tryout later.
                    </p>
                </div>
            </BaseModalHeader>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex gap-3 px-8 py-3">
                    <button
                        type="button"
                        :disabled="processing"
                        class="flex-1 rounded-full border border-outline-variant bg-surface-white px-5 py-3 text-label-md font-semibold text-text-heading transition-all hover:bg-surface-container-low disabled:cursor-not-allowed disabled:opacity-50"
                        @click="emit('close')"
                    >
                        Stay
                    </button>
                    <button
                        type="button"
                        :disabled="processing"
                        class="flex-1 rounded-full bg-error-red px-5 py-3 text-label-md font-semibold text-on-error shadow-md transition-all hover:bg-error-red/90 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="emit('confirm')"
                    >
                        {{ processing ? 'Exiting...' : 'Exit Tryout' }}
                    </button>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
