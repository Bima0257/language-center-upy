<script setup>
import { IconBook2, IconInfoCircle, IconListCheck } from '@tabler/icons-vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    sectionName: { type: String, default: '' },
    sectionDescription: { type: String, default: '' },
    sectionInstruction: { type: String, default: '' },
    partName: { type: String, default: '' },
    partInstruction: { type: String, default: '' },
});

defineEmits(['close']);
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="3xl"
        aria-labelledby="petunjuk-pengerjaan-title"
        @close="$emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start gap-3 px-6 py-4">
                    <BaseIconBadge :size="40">
                        <IconInfoCircle :size="20" />
                    </BaseIconBadge>
                    <div class="min-w-0">
                        <h2 id="petunjuk-pengerjaan-title" class="text-title-lg font-semibold text-text-heading">
                            Examination Instructions
                        </h2>
                        <p class="truncate text-label-md text-text-muted">
                            Section and part details
                        </p>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <div class="max-h-[60vh] space-y-4 overflow-y-auto overscroll-y-contain px-6 py-5">
            <div class="rounded-2xl border border-outline-variant/30 bg-surface-container-lowest p-4">
                <div class="mb-3 flex items-start gap-2">
                    <IconBook2 :size="18" class="mt-0.5 shrink-0 text-primary" />
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-text-muted">
                            Section
                        </p>
                        <h3 class="truncate text-body-md font-semibold text-text-heading">
                            {{ sectionName || '-' }}
                        </h3>
                    </div>
                </div>
                <div v-if="sectionDescription" class="mb-3">
                    <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-text-muted">
                        Description
                    </p>
                    <RichTextViewer
                        :content="sectionDescription"
                        class="text-body-md leading-relaxed [&_p]:mb-2.5 [&_ul]:mb-2.5 [&_ol]:mb-2.5 [&_h1]:mb-2.5 [&_h2]:mb-2 [&_h3]:mb-2 [&>:last-child]:mb-0"
                    />
                </div>
                <div v-if="sectionInstruction">
                    <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-text-muted">
                        Instructions
                    </p>
                    <RichTextViewer
                        :content="sectionInstruction"
                        class="text-body-md leading-relaxed [&_p]:mb-2.5 [&_ul]:mb-2.5 [&_ol]:mb-2.5 [&_h1]:mb-2.5 [&_h2]:mb-2 [&_h3]:mb-2 [&>:last-child]:mb-0"
                    />
                </div>
                <p v-if="!sectionDescription && !sectionInstruction" class="text-body-md text-text-muted">
                    No description or instructions are available for this section.
                </p>
            </div>

            <div class="rounded-2xl border border-outline-variant/30 bg-surface-container-lowest p-4">
                <div class="mb-3 flex items-start gap-2">
                    <IconListCheck :size="18" class="mt-0.5 shrink-0 text-primary" />
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-text-muted">
                            Part
                        </p>
                        <h3 class="truncate text-body-md font-semibold text-text-heading">
                            {{ partName || '-' }}
                        </h3>
                    </div>
                </div>
                <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-text-muted">
                    Instructions
                </p>
                <RichTextViewer
                    v-if="partInstruction"
                    :content="partInstruction"
                    class="text-body-md leading-relaxed [&_p]:mb-2.5 [&_ul]:mb-2.5 [&_ol]:mb-2.5 [&_h1]:mb-2.5 [&_h2]:mb-2 [&_h3]:mb-2 [&>:last-child]:mb-0"
                />
                <p v-else class="text-body-md text-text-muted">
                    No instructions are available for this part.
                </p>
            </div>
        </div>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-end px-6 py-3">
                    <BaseButton size="sm" @click="$emit('close')">
                        Close
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
