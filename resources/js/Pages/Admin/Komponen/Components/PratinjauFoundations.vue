<script setup>
import { IconAlertTriangle, IconCategory, IconCheck, IconFileDescription } from "@tabler/icons-vue";
import EmptyState from "@/Components/Shared/EmptyState.vue";
import StatusBadge from "@/Components/Shared/StatusBadge.vue";
import PreviewCard from "@/Pages/Admin/Komponen/Components/KartuPratinjau.vue";
import GrupPratinjau from "@/Pages/Admin/Komponen/Components/GrupPratinjau.vue";

defineProps({
    group: { type: Object, required: true },
    componentMeta: { type: Object, required: true },
    isVisible: { type: Function, required: true },
});
</script>

<template>
    <GrupPratinjau :group="group">
        <PreviewCard
            v-if="isVisible('BaseCard')"
            name="BaseCard"
            scope="Global"
            :description="componentMeta.BaseCard.description"
            :path="componentMeta.BaseCard.path"
        >
            <div class="rounded-2xl border border-outline-variant/30 bg-surface-container-low p-4">
                <p class="text-title-lg font-semibold text-text-heading">Card preview</p>
                <p class="mt-1 text-body-md text-text-body">
                    Slot bebas dapat berisi ringkasan, form, atau data.
                </p>
            </div>
        </PreviewCard>

        <PreviewCard
            v-if="isVisible('BaseBadge')"
            name="BaseBadge"
            scope="Global"
            :description="componentMeta.BaseBadge.description"
            :path="componentMeta.BaseBadge.path"
        >
            <div class="flex flex-wrap gap-2">
                <BaseBadge variant="neutral">Neutral</BaseBadge>
                <BaseBadge variant="primary">Primary</BaseBadge>
                <BaseBadge variant="secondary">Secondary</BaseBadge>
                <BaseBadge variant="success">Success</BaseBadge>
                <BaseBadge variant="warning">Warning</BaseBadge>
                <BaseBadge variant="danger">Danger</BaseBadge>
                <BaseBadge variant="pastel">Pastel</BaseBadge>
                <BaseBadge variant="pastel-peach">Peach</BaseBadge>
            </div>
        </PreviewCard>

        <PreviewCard
            v-if="isVisible('BaseCountBadge')"
            name="BaseCountBadge"
            scope="Global"
            :description="componentMeta.BaseCountBadge.description"
            :path="componentMeta.BaseCountBadge.path"
        >
            <div class="flex flex-wrap items-center gap-3">
                <BaseButton variant="success" size="sm">
                    Setujui semua
                    <BaseCountBadge :count="18" tone="success" />
                </BaseButton>
                <BaseButton variant="secondary" size="sm">
                    Filter
                    <BaseCountBadge :count="3" tone="brand" />
                </BaseButton>
                <BaseCountBadge :count="8" tone="soft" />
                <BaseCountBadge :count="120" tone="brand" />
            </div>
        </PreviewCard>

        <PreviewCard
            v-if="isVisible('BaseAvatar')"
            name="BaseAvatar"
            scope="Global"
            :description="componentMeta.BaseAvatar.description"
            :path="componentMeta.BaseAvatar.path"
        >
            <div class="flex flex-wrap items-center gap-5">
                <BaseAvatar name="Ayu Pratama" :size="56" />
                <BaseAvatar name="UPY" variant="neutral" :size="48" />
                <BaseAvatar
                    src="/assets/image/brand/logo-upy.png"
                    name="UPY Language Center"
                    :size="64"
                    class="border-2 border-outline-variant"
                />
            </div>
        </PreviewCard>

        <PreviewCard
            v-if="isVisible('BaseIconBadge')"
            name="BaseIconBadge"
            scope="Global"
            :description="componentMeta.BaseIconBadge.description"
            :path="componentMeta.BaseIconBadge.path"
        >
            <div class="flex flex-wrap items-center gap-3">
                <BaseIconBadge :size="40">
                    <IconCategory :size="20" />
                </BaseIconBadge>
                <BaseIconBadge :size="48">
                    <IconFileDescription :size="24" />
                </BaseIconBadge>
                <BaseIconBadge :size="32" variant="warning">
                    <IconAlertTriangle :size="16" />
                </BaseIconBadge>
                <BaseIconBadge :size="32" variant="solid">
                    <IconCheck :size="16" />
                </BaseIconBadge>
                <div class="rounded-xl bg-primary-container p-3">
                    <BaseIconBadge :size="32" variant="on-primary">
                        <IconCheck :size="16" />
                    </BaseIconBadge>
                </div>
            </div>
        </PreviewCard>

        <PreviewCard
            v-if="isVisible('EmptyState')"
            name="EmptyState"
            scope="Reusable"
            :description="componentMeta.EmptyState.description"
            :path="componentMeta.EmptyState.path"
        >
            <EmptyState
                :icon="IconFileDescription"
                title="Belum ada materi"
                description="Tambahkan materi pertama untuk mulai mengisi daftar."
                class="p-6!"
            >
                <BaseButton size="sm" class="mt-4">Tambah Materi</BaseButton>
            </EmptyState>
        </PreviewCard>

        <PreviewCard
            v-if="isVisible('StatusBadge')"
            name="StatusBadge"
            scope="Reusable"
            :description="componentMeta.StatusBadge.description"
            :path="componentMeta.StatusBadge.path"
        >
            <div class="flex flex-wrap gap-2">
                <StatusBadge status="draft" />
                <StatusBadge status="approved" />
                <StatusBadge status="rejected" />
                <StatusBadge status="custom" :labels="{ custom: 'Kustom' }" />
            </div>
        </PreviewCard>
    </GrupPratinjau>
</template>
