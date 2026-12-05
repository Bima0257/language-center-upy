<script setup>
import { IconX } from '@tabler/icons-vue';
import { ikonKeunggulan } from '@/constants/keunggulan';

const props = defineProps({
    show: { type: Boolean, default: false },
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    editingKeunggulan: { type: Object, default: null },
    ikonOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="3xl"
        aria-labelledby="keunggulan-modal-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                        <h2 id="keunggulan-modal-title" class="text-headline-md font-bold text-text-heading">
                            {{ props.creating ? 'Tambah Keunggulan' : 'Ubah Keunggulan' }}
                        </h2>
                        <BaseIconButton :size="36" aria-label="Tutup form keunggulan" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="form-keunggulan" class="space-y-4 px-8 pb-6 pt-5" @submit.prevent="emit('submit')">
                <div>
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Judul *</label>
                    <input
                        v-model="props.form.judul"
                        type="text"
                        required
                        maxlength="120"
                        placeholder="Tes Digital Terintegrasi"
                        class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                    />
                    <p v-if="props.form.errors.judul" class="mt-1 text-xs text-error-red">{{ props.form.errors.judul }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Deskripsi *</label>
                    <textarea
                        v-model="props.form.deskripsi"
                        rows="3"
                        required
                        maxlength="300"
                        placeholder="Pendaftaran, pelaksanaan tes, hasil, dan sertifikat dikelola dalam satu platform."
                        class="w-full resize-none rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                    ></textarea>
                    <p class="mt-1 text-xs text-text-muted">Maksimal 300 karakter.</p>
                    <p v-if="props.form.errors.deskripsi" class="mt-1 text-xs text-error-red">{{ props.form.errors.deskripsi }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Ikon *</label>
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <component :is="ikonKeunggulan(props.form.ikon)" :size="20" stroke="1.5" />
                        </div>
                        <select
                            v-model="props.form.ikon"
                            required
                            class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                        >
                            <option
                                v-for="option in props.ikonOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <p v-if="props.form.errors.ikon" class="mt-1 text-xs text-error-red">{{ props.form.errors.ikon }}</p>
                </div>

                <BaseToggle
                    :model-value="props.form.aktif"
                    label="Tampilkan keunggulan"
                    on-label="Aktif"
                    off-label="Nonaktif"
                    @update:model-value="props.form.aktif = $event"
                />
            </form>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-keunggulan"
                        :processing="props.form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
