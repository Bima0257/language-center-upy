<script setup>
import { IconCategory } from "@tabler/icons-vue";

defineProps({
    componentCount: { type: Number, required: true },
    globalComponentCount: { type: Number, required: true },
    reusableComponentCount: { type: Number, required: true },
});
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <BaseCard class="flex items-center gap-4 p-5">
            <BaseIconBadge :size="44">
                <IconCategory :size="22" />
            </BaseIconBadge>
            <div>
                <p class="text-headline-md font-bold text-text-heading">{{ componentCount }}</p>
                <p class="text-label-md text-text-muted">Komponen terdaftar</p>
            </div>
        </BaseCard>
        <BaseCard class="flex items-center gap-4 p-5">
            <BaseIconBadge :size="44">
                <span class="text-title-lg font-bold">G</span>
            </BaseIconBadge>
            <div>
                <p class="text-headline-md font-bold text-text-heading">{{ globalComponentCount }}</p>
                <p class="text-label-md text-text-muted">Global auto-registered</p>
            </div>
        </BaseCard>
        <BaseCard class="flex items-center gap-4 p-5">
            <BaseIconBadge :size="44">
                <span class="text-title-lg font-bold">R</span>
            </BaseIconBadge>
            <div>
                <p class="text-headline-md font-bold text-text-heading">{{ reusableComponentCount }}</p>
                <p class="text-label-md text-text-muted">Reusable explicit import</p>
            </div>
        </BaseCard>
    </div>
</template>
