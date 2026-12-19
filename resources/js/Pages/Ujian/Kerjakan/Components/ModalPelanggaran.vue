<script setup>
import { IconAlertTriangle, IconX } from '@tabler/icons-vue';

defineProps({
    show: { type: Boolean, default: false },
    message: { type: String, default: '' },
    strike: { type: Number, default: 0 },
    batas: { type: Number, default: 3 },
    sesiResmi: { type: Boolean, default: true },
    locked: { type: Boolean, default: false },
});

defineEmits(['close', 'back']);
</script>

<template>
    <BaseModal
        :show="show"
        max-width="md"
        fit-content
        :closeable="false"
        aria-labelledby="violation-modal-title"
        @keydown.esc.prevent.stop
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-start gap-4">
                        <BaseIconBadge :size="48" variant="warning">
                            <IconAlertTriangle :size="24" />
                        </BaseIconBadge>
                        <div class="flex-1">
                            <h3 id="violation-modal-title" class="text-title-lg font-semibold text-text-heading mb-1">
                                {{ strike > batas ? 'Violation Limit Exceeded' : 'Violation Warning' }}
                            </h3>
                            <p class="text-text-body text-body-md">{{ message || 'Suspicious activity has been detected.' }}</p>
                            <p class="text-error-red text-label-md mt-2 font-medium">
                                <template v-if="strike > batas">
                                    <template v-if="sesiResmi">
                                        Your session has been flagged and is awaiting the proctor's decision. You may continue the examination.
                                    </template>
                                    <template v-else>
                                        The maximum limit has been exceeded. The violation will still be recorded.
                                    </template>
                                </template>
                                <template v-else>
                                    Maximum of {{ batas }} violations.
                                    <template v-if="sesiResmi">
                                        Exceeding the limit will flag the session for proctor review.
                                    </template>
                                    <template v-else>
                                        The violation will still be recorded.
                                    </template>
                                </template>
                            </p>
                        </div>
                        <BaseIconButton
                            v-if="!locked"
                            :size="36"
                            aria-label="Close warning"
                            @click="$emit('close')"
                        >
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-end px-8 py-3">
                    <button
                        type="button"
                        @click="$emit('back')"
                        class="px-5 py-2.5 rounded-full text-label-md font-semibold bg-accent text-on-accent hover:bg-accent/90 transition-all shadow-md active:scale-95 duration-150"
                    >
                        {{ locked ? 'Return to Fullscreen' : 'Return to Examination' }}
                    </button>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
