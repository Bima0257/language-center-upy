<script setup>
import { computed } from 'vue';
import { IconChartBar, IconClipboardCheck, IconFileDescription, IconMail, IconPencil, IconPhone } from '@tabler/icons-vue';
import BaseAvatar from '@/Components/Base/BaseAvatar.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseIconBadge from '@/Components/Base/BaseIconBadge.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';

defineEmits(['edit-photo']);

const props = defineProps({
    user: { type: Object, required: true },
    statistik: { type: Object, default: () => ({}) },
    roleLabel: { type: String, default: 'Peserta' },
    tampilkanStatistik: { type: Boolean, default: false },
});

const avatarSrc = computed(() => (props.user.foto ? `/media/${props.user.foto}` : null));

const statistikItems = computed(() => [
    {
        label: 'Pendaftaran',
        value: props.statistik?.pendaftaran ?? 0,
        icon: IconFileDescription,
    },
    {
        label: 'Ujian Diikuti',
        value: props.statistik?.ujian_diikuti ?? 0,
        icon: IconClipboardCheck,
    },
    {
        label: 'Hasil Ujian',
        value: props.statistik?.hasil_ujian ?? 0,
        icon: IconChartBar,
    },
]);
</script>

<template>
    <BaseCard>
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between lg:gap-8">
            <div class="flex min-w-0 flex-1 items-center gap-4 sm:gap-5">
                <div class="relative shrink-0">
                    <BaseAvatar
                        :src="avatarSrc"
                        :name="user.name"
                        :size="96"
                        variant="neutral"
                        initials-class="text-headline-md"
                        class="border border-outline-variant/60"
                    />

                    <BaseIconButton
                        type="button"
                        variant="outline"
                        :size="30"
                        aria-label="Ganti foto profil"
                        title="Ganti foto profil"
                        class="absolute -bottom-1 -right-1 shadow-soft ring-2 ring-surface-white"
                        @click="$emit('edit-photo')"
                    >
                        <IconPencil :size="14" />
                    </BaseIconButton>
                </div>

                <div class="min-w-0 space-y-2">
                    <div class="flex min-w-0 flex-wrap items-center gap-2">
                        <h2 class="min-w-0 break-words text-headline-md font-bold leading-tight text-text-heading">
                            {{ user.name }}
                        </h2>
                        <BaseBadge variant="secondary">{{ roleLabel }}</BaseBadge>
                    </div>

                    <div class="space-y-1 text-body-md text-text-muted">
                        <p class="flex min-w-0 items-center gap-2">
                            <IconMail :size="16" class="shrink-0" />
                            <span class="truncate">{{ user.email }}</span>
                        </p>
                        <p v-if="user.nomor_telepon" class="flex min-w-0 items-center gap-2">
                            <IconPhone :size="16" class="shrink-0" />
                            <span>{{ user.nomor_telepon }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-if="tampilkanStatistik"
                class="grid shrink-0 grid-cols-3 gap-4 border-t border-outline-variant/60 pt-5 lg:flex lg:items-center lg:gap-0 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0"
            >
                <div
                    v-for="(item, index) in statistikItems"
                    :key="item.label"
                    class="flex min-w-0 flex-col items-center gap-1 text-center lg:min-w-24 lg:px-6"
                    :class="index > 0 ? 'lg:border-l lg:border-outline-variant/60' : ''"
                >
                    <BaseIconBadge :size="40">
                        <component :is="item.icon" :size="20" />
                    </BaseIconBadge>
                    <span class="text-title-lg font-semibold text-text-heading">{{ item.value }}</span>
                    <span class="text-label-md text-text-muted">{{ item.label }}</span>
                </div>
            </div>
        </div>
    </BaseCard>
</template>
