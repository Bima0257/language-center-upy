<script setup>
import { computed, useId } from 'vue';
import { IconX } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    maxWidth: { type: String, default: '3xl' },
    closeLabel: { type: String, default: 'Tutup' },
});

const emit = defineEmits(['close']);

const uid = useId();
const titleId = computed(() => `detail-modal-title-${uid}`);
const subtitleId = computed(() => `detail-modal-subtitle-${uid}`);
</script>

<template>
    <BaseModal
        :show="props.show"
        :max-width="props.maxWidth"
        :aria-labelledby="titleId"
        :aria-describedby="props.subtitle ? subtitleId : undefined"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start justify-between gap-4 px-6 py-4">
                    <div class="min-w-0">
                        <h2 :id="titleId" class="text-title-lg font-semibold text-text-heading">
                            {{ props.title }}
                        </h2>
                        <p
                            v-if="props.subtitle"
                            :id="subtitleId"
                            class="mt-1 break-words text-label-md text-text-muted"
                        >
                            {{ props.subtitle }}
                        </p>
                    </div>
                    <BaseIconButton
                        :size="32"
                        variant="ghost"
                        aria-label="Tutup dialog"
                        @click="emit('close')"
                    >
                        <IconX :size="18" />
                    </BaseIconButton>
                </div>
            </BaseModalHeader>
        </template>

        <div class="px-6 py-5">
            <slot />
        </div>

        <template #footer>
            <BaseModalFooter>
                <div class="flex flex-wrap items-center justify-end gap-2 px-6 py-4">
                    <slot name="footer">
                        <BaseButton variant="secondary" size="sm" @click="emit('close')">
                            {{ props.closeLabel }}
                        </BaseButton>
                    </slot>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
