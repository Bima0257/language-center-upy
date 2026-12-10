<script setup>
import { computed } from 'vue';
import { IconX } from '@tabler/icons-vue';
import FileUpload from '@/Components/Shared/FileUpload.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    editingSlide: { type: Object, default: null },
});

const emit = defineEmits(['close', 'submit']);

const previewGambar = computed(() => {
    if (props.form.gambar) return null;
    if (props.form.hapus_gambar) return null;

    return props.editingSlide?.gambar_url || null;
});
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="4xl"
        aria-labelledby="slide-hero-modal-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                        <h2 id="slide-hero-modal-title" class="text-headline-md font-bold text-text-heading">
                            {{ props.creating ? 'Tambah Slide Hero' : 'Ubah Slide Hero' }}
                        </h2>
                        <BaseIconButton :size="36" aria-label="Tutup form slide hero" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="form-slide-hero" class="px-8 pb-6 pt-5" @submit.prevent="emit('submit')">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
                    <div class="space-y-4">
                        <div>
                            <label class="mb-1.5 block text-label-md font-medium text-text-heading">Judul *</label>
                            <input
                                v-model="props.form.judul"
                                type="text"
                                required
                                maxlength="120"
                                placeholder="Kuasai Tes Bahasa. Raih Masa Depanmu."
                                class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                            />
                            <p v-if="props.form.errors.judul" class="mt-1 text-xs text-error-red">{{ props.form.errors.judul }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-label-md font-medium text-text-heading">Subjudul</label>
                            <textarea
                                v-model="props.form.subjudul"
                                rows="2"
                                maxlength="300"
                                placeholder="Cara cerdas untuk berlatih dan sukses dengan metodologi berpengalaman."
                                class="w-full resize-none rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                            ></textarea>
                            <p v-if="props.form.errors.subjudul" class="mt-1 text-xs text-error-red">{{ props.form.errors.subjudul }}</p>
                        </div>

                        <div class="rounded-2xl border border-outline-variant/30 bg-surface-container-low p-4">
                            <p class="text-label-md font-semibold text-text-heading">Tombol CTA</p>
                            <p class="mb-3 mt-0.5 text-xs text-text-muted">Isi keduanya atau kosongkan keduanya.</p>
                            <BaseFormGrid>
                                <div>
                                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Label Tombol</label>
                                    <input
                                        v-model="props.form.label_cta"
                                        type="text"
                                        maxlength="40"
                                        placeholder="Jelajahi Materi"
                                        class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                                    />
                                    <p v-if="props.form.errors.label_cta" class="mt-1 text-xs text-error-red">{{ props.form.errors.label_cta }}</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">URL Tujuan</label>
                                    <input
                                        v-model="props.form.url_cta"
                                        type="text"
                                        maxlength="2048"
                                        placeholder="/register atau #features"
                                        class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                                    />
                                    <p class="mt-1 text-xs text-text-muted">Gunakan /path, #anchor, atau URL lengkap.</p>
                                    <p v-if="props.form.errors.url_cta" class="mt-1 text-xs text-error-red">{{ props.form.errors.url_cta }}</p>
                                </div>
                            </BaseFormGrid>
                        </div>

                        <BaseToggle
                            :model-value="props.form.aktif"
                            label="Tampilkan slide"
                            on-label="Aktif"
                            off-label="Nonaktif"
                            @update:model-value="props.form.aktif = $event"
                        />
                    </div>

                    <div class="space-y-4">
                        <FileUpload
                            v-model="props.form.gambar"
                            label="Gambar Slide"
                            accept="image/jpeg,image/png,image/webp"
                            media-type="image"
                            variant="dropzone"
                            preview-in-dropzone
                            preview-height-class="max-h-48"
                            placeholder="Pilih gambar slide"
                            :hint="`JPG, PNG, atau WebP. Maks. ${$page.props.image?.uploadMaxMb ?? 10}MB, otomatis dikompres ke maks ${$page.props.image?.outputMaxMb ?? 2}MB.`"
                            :preview-url="previewGambar"
                            :error="props.form.errors.gambar"
                        />

                        <label
                            v-if="!props.creating && props.editingSlide?.gambar_url && !props.form.gambar"
                            class="flex items-center gap-2 text-label-md text-text-body"
                        >
                            <input
                                v-model="props.form.hapus_gambar"
                                type="checkbox"
                                class="h-4 w-4 rounded border-outline-variant text-secondary focus:ring-secondary"
                            />
                            Hapus gambar saat simpan
                        </label>

                        <div>
                            <label class="mb-1.5 block text-label-md font-medium text-text-heading">Teks Alternatif Gambar</label>
                            <textarea
                                v-model="props.form.teks_alternatif"
                                rows="2"
                                maxlength="150"
                                placeholder="Deskripsi singkat gambar"
                                class="w-full resize-none rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                            ></textarea>
                            <p class="mt-1 text-xs text-text-muted">Kosongkan untuk memakai judul slide.</p>
                            <p v-if="props.form.errors.teks_alternatif" class="mt-1 text-xs text-error-red">{{ props.form.errors.teks_alternatif }}</p>
                        </div>
                    </div>
                </div>
            </form>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-slide-hero"
                        :processing="props.form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
