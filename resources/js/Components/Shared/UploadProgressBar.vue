<script setup>
import { computed } from 'vue';
import { IconFileMusic, IconPhoto, IconFiles } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    label: { type: String, default: 'Mengunggah file...' },
    mediaType: { type: String, default: 'audio' },
    progress: { type: Number, default: 0 },
});

const barWidth = computed(() => `${Math.min(100, Math.max(0, props.progress))}%`);

const title = computed(() => {
    if (props.mediaType === 'image') return 'Memproses Gambar';
    if (props.mediaType === 'both') return 'Memproses File';
    return 'Memproses Audio';
});

const icon = computed(() => {
    if (props.mediaType === 'image') return IconPhoto;
    if (props.mediaType === 'both') return IconFiles;
    return IconFileMusic;
});
</script>

<template>
    <BaseModal
        :show="show"
        max-width="sm"
        :closeable="false"
        aria-labelledby="upload-progress-title"
        aria-describedby="upload-progress-description"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-6 py-4 text-center">
                    <h3 id="upload-progress-title" class="text-title-lg font-semibold text-text-heading">
                        {{ title }}
                    </h3>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <div class="px-6 pb-6 pt-5 text-center" role="status" aria-live="polite">
                <BaseIconBadge :size="56" class="mx-auto mb-4">
                    <component :is="icon" :size="28" class="animate-pulse" />
                </BaseIconBadge>
                <p id="upload-progress-description" class="mb-6 text-body-md text-text-body">{{ label }}</p>
                <div
                    class="h-2.5 overflow-hidden rounded-full bg-surface-container"
                    role="progressbar"
                    :aria-valuemin="0"
                    :aria-valuemax="100"
                    :aria-valuenow="props.progress"
                >
                    <div
                        v-if="props.progress > 0"
                        class="h-full rounded-full bg-primary-container transition-all dark:bg-primary"
                        :style="{ width: barWidth }"
                    ></div>
                    <div
                        v-else
                        class="progress-bar-animated h-full w-1/3 rounded-full bg-primary-container dark:bg-primary"
                    ></div>
                </div>
                <p v-if="props.progress > 0" class="mt-2 text-label-md text-text-muted">
                    {{ props.progress }}%
                </p>
                <p class="mt-4 text-label-md text-text-muted">
                    File besar bisa memakan waktu beberapa detik. Mohon jangan tutup halaman ini.
                </p>
            </div>
        </template>
    </BaseModal>
</template>
