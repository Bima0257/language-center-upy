<script setup>
import { useForm } from '@inertiajs/vue3';
import { IconX } from '@tabler/icons-vue';
import BaseAvatar from '@/Components/Base/BaseAvatar.vue';
import BaseFormActions from '@/Components/Base/BaseFormActions.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';
import FileUpload from '@/Components/Shared/FileUpload.vue';

defineProps({
    show: { type: Boolean, default: false },
    currentPhoto: { type: String, default: null },
    nama: { type: String, default: '' },
});

const emit = defineEmits(['close']);

const form = useForm({
    foto: null,
});

function close() {
    form.reset();
    form.clearErrors();
    emit('close');
}

function submit() {
    form.post(route('profile.photo.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
}
</script>

<template>
    <BaseModal
        :show="show"
        max-width="lg"
        aria-labelledby="foto-profil-modal-title"
        @close="close"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-6 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 id="foto-profil-modal-title" class="text-title-lg font-semibold text-text-heading">
                                Ganti Foto Profil
                            </h2>
                            <p class="mt-1 text-label-md text-text-muted">
                                Unggah foto terbaru untuk profil Anda.
                            </p>
                        </div>
                        <BaseIconButton
                            type="button"
                            :size="36"
                            aria-label="Tutup ganti foto profil"
                            @click="close"
                        >
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form
                id="form-foto-profil"
                class="space-y-4 px-6 py-5"
                @submit.prevent="submit"
            >
                <div class="flex flex-col items-center gap-2">
                    <BaseAvatar
                        :src="currentPhoto"
                        :name="nama"
                        :size="96"
                        variant="neutral"
                        initials-class="text-headline-md"
                        class="border border-outline-variant/60"
                    />
                    <p class="text-xs text-text-muted">
                        {{ currentPhoto ? 'Foto saat ini' : 'Belum ada foto profil' }}
                    </p>
                </div>

                <FileUpload
                    v-model="form.foto"
                    label="Foto Baru"
                    accept="image/jpeg,image/png,image/webp"
                    media-type="image"
                    variant="dropzone"
                    preview-in-dropzone
                    preview-height-class="max-h-56"
                    placeholder="Pilih foto profil"
                    :hint="`JPG, PNG, atau WebP. Maks. ${$page.props.image?.uploadMaxMb ?? 5}MB, dimensi maks. ${$page.props.image?.maxDimension ?? 6000}×${$page.props.image?.maxDimension ?? 6000}px, otomatis dikompres ke maks ${$page.props.image?.outputMaxMb ?? 2}MB.`"
                    :error="form.errors.foto"
                    required
                />
            </form>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="px-6 py-3">
                    <BaseFormActions
                        form="form-foto-profil"
                        :processing="form.processing"
                        @cancel="close"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
