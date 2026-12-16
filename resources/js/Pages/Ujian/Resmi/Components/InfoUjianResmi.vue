<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';
import { IconClock, IconFileDescription } from '@tabler/icons-vue';

defineProps({
    ujian: { type: Object, required: true },
});
</script>

<template>
    <header class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-start">
        <BaseIconBadge :size="52">
            <IconFileDescription :size="24" stroke="1.8" />
        </BaseIconBadge>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="break-words text-lg font-bold leading-snug text-text-heading sm:text-title-lg">
                    {{ ujian.judul }}
                </h2>
                <BaseBadge v-if="ujian.program_tes?.nama" variant="pastel-blue" wrap>
                    {{ ujian.program_tes.nama }}
                </BaseBadge>
                <BaseBadge v-if="ujian.pelaksanaan === 'offline'" variant="pastel-peach" wrap>
                    Offline
                </BaseBadge>
            </div>

            <RichTextViewer
                v-if="ujian.deskripsi"
                :content="ujian.deskripsi"
                :clamp="2"
                class="mt-1.5 break-words text-label-md leading-relaxed text-text-body"
            />

            <p
                v-if="ujian.durasi_menit"
                class="mt-2 flex items-center gap-1.5 text-label-md text-text-muted"
            >
                <IconClock :size="14" class="shrink-0" />
                Durasi {{ ujian.durasi_menit }} menit
            </p>
            <p
                v-if="ujian.pelaksanaan === 'offline'"
                class="mt-2 text-label-md text-text-muted"
            >
                Ujian dilaksanakan secara offline.
            </p>
        </div>
    </header>
</template>
