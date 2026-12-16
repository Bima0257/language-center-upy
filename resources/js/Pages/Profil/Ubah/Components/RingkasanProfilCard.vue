<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    IconChartBar,
    IconClipboardCheck,
    IconFileDescription,
    IconLoader2,
    IconMail,
    IconPencil,
    IconPhone,
} from '@tabler/icons-vue';
import BaseAvatar from '@/Components/Base/BaseAvatar.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseIconBadge from '@/Components/Base/BaseIconBadge.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import { useToast } from '@/Composables/useToast';
import { FOTO_PROFIL_DEFAULT, fotoProfilUrl } from '@/constants/profil';

const props = defineProps({
    user: { type: Object, required: true },
    statistik: { type: Object, default: () => ({}) },
    roleLabel: { type: String, default: 'Peserta' },
    tampilkanStatistik: { type: Boolean, default: false },
});

const toast = useToast();
const inputFoto = ref(null);
const form = useForm({
    foto: null,
});

const avatarSrc = computed(() => fotoProfilUrl(props.user.foto));

function bukaPemilihFoto() {
    if (form.processing) return;

    inputFoto.value?.click();
}

function pilihFoto(event) {
    const file = event.target.files?.[0];

    if (!file) return;

    form.foto = file;
    form.post(route('profile.photo.update'), {
        forceFormData: true,
        preserveScroll: true,
        onError: (errors) => {
            toast.error(errors.foto || 'Gagal memperbarui foto profil.');
        },
        onFinish: () => {
            form.reset();
            form.clearErrors();

            if (inputFoto.value) {
                inputFoto.value.value = '';
            }
        },
    });
}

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
    <BaseCard padding="p-4 sm:p-6">
        <div class="flex flex-col gap-4 sm:gap-6 lg:flex-row lg:items-center lg:justify-between lg:gap-8">
            <div class="flex min-w-0 flex-1 items-center gap-3 sm:gap-5">
                <div class="relative shrink-0">
                    <BaseAvatar
                        :src="avatarSrc"
                        :fallback-src="FOTO_PROFIL_DEFAULT"
                        :name="user.name"
                        :size="96"
                        variant="neutral"
                        initials-class="text-headline-md"
                        class="border border-outline-variant/60"
                    />

                    <div
                        v-if="form.processing"
                        class="absolute inset-0 z-10 flex items-center justify-center rounded-full bg-scrim/50"
                    >
                        <IconLoader2 :size="28" class="animate-spin text-on-primary" />
                    </div>

                    <input
                        ref="inputFoto"
                        type="file"
                        class="hidden"
                        accept="image/jpeg,image/png,image/webp"
                        @change="pilihFoto"
                    />

                    <BaseIconButton
                        type="button"
                        variant="outline"
                        :size="34"
                        aria-label="Ganti foto profil"
                        title="Ganti foto profil"
                        class="absolute -bottom-1 -right-1 shadow-soft ring-2 ring-surface-white after:absolute after:-inset-1.5 after:content-['']"
                        :disabled="form.processing"
                        @click="bukaPemilihFoto"
                    >
                        <IconPencil :size="14" />
                    </BaseIconButton>
                </div>

                <div class="min-w-0 space-y-2">
                    <div class="flex min-w-0 flex-wrap items-center gap-2">
                        <h2 class="min-w-0 break-words text-title-lg font-bold leading-tight text-text-heading sm:text-headline-md">
                            {{ user.name }}
                        </h2>
                        <BaseBadge variant="secondary" wrap>{{ roleLabel }}</BaseBadge>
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
                class="grid shrink-0 grid-cols-3 gap-2 border-t border-outline-variant/60 pt-4 sm:gap-4 sm:pt-5 lg:flex lg:items-center lg:gap-0 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0"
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
                    <span class="break-words text-[12px] leading-snug text-text-muted sm:text-label-md">{{ item.label }}</span>
                </div>
            </div>
        </div>
    </BaseCard>
</template>
