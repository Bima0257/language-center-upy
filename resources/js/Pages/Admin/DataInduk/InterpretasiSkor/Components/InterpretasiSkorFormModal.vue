<script setup>
import { watch } from 'vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import { IconX } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    editing: { type: Boolean, default: false },
    form: { type: Object, required: true },
    programTes: { type: Object, required: true },
    skalaTotal: { type: Object, default: null },
});

const emit = defineEmits(['close', 'submit']);

watch(
    () => props.form.tingkat_cefr,
    (value) => {
        const uppercased = String(value ?? '').toUpperCase();

        if (value !== uppercased) {
            props.form.tingkat_cefr = uppercased;
        }
    },
);
</script>

<template>
    <BaseModal
        :show="props.show"
        @close="emit('close')"
        max-width="3xl"
        aria-labelledby="interpretasi-skor-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-center justify-between">
                         <h2 id="interpretasi-skor-modal-title" class="text-headline-md font-bold text-text-heading">{{ props.editing ? 'Ubah Interpretasi Skor' : 'Tambah Interpretasi' }}</h2>
                         <BaseIconButton :size="36" aria-label="Tutup form interpretasi skor" @click="emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form id="form-interpretasi-skor" @submit.prevent="emit('submit')" class="space-y-5 px-8 pb-8 pt-6">
                <div class="rounded-2xl bg-surface-container-low px-4 py-3">
                    <p class="text-label-md text-text-muted">Program Tes</p>
                    <p class="text-body-md font-semibold text-text-heading mt-1">{{ props.programTes.kode }} - {{ props.programTes.nama }}</p>
                </div>
                <p v-if="props.form.errors.program_tes_id || props.form.errors.skema_penilaian_id" class="text-error-red text-xs">
                    {{ props.form.errors.program_tes_id || props.form.errors.skema_penilaian_id }}
                </p>
                <p class="text-label-md text-text-muted">
                    Rentang harus berurutan, tidak overlap, tanpa celah, dan menutup total skala
                    <template v-if="props.skalaTotal">({{ props.skalaTotal.minimum ?? '—' }}–{{ props.skalaTotal.maximum ?? '—' }})</template>.
                </p>

                <BaseFormGrid>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Min Skor *</label>
                        <input type="number" v-model="props.form.skor_minimum" required min="0"
                               class="w-full px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p v-if="props.form.errors.skor_minimum" class="text-error-red text-xs mt-1">{{ props.form.errors.skor_minimum }}</p>
                    </div>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Max Skor *</label>
                        <input type="number" v-model="props.form.skor_maksimum" required min="0"
                               class="w-full px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p v-if="props.form.errors.skor_maksimum" class="text-error-red text-xs mt-1">{{ props.form.errors.skor_maksimum }}</p>
                    </div>
                </BaseFormGrid>

                <BaseFormGrid>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">CEFR *</label>
                        <input type="text" v-model="props.form.tingkat_cefr" required maxlength="10" placeholder="B1+"
                               class="w-full px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p v-if="props.form.errors.tingkat_cefr" class="text-error-red text-xs mt-1">{{ props.form.errors.tingkat_cefr }}</p>
                    </div>
                    <div>
                        <label class="text-label-md font-medium text-text-heading block mb-1.5">Label *</label>
                        <input type="text" v-model="props.form.label_tingkat" required maxlength="50" placeholder="Good"
                               class="w-full px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary" />
                        <p v-if="props.form.errors.label_tingkat" class="text-error-red text-xs mt-1">{{ props.form.errors.label_tingkat }}</p>
                    </div>
                </BaseFormGrid>

                <div>
                    <label class="text-label-md font-medium text-text-heading block mb-1.5">Deskripsi</label>
                    <RichTextEditor
                        v-model="props.form.deskripsi"
                        placeholder="Deskripsi interpretasi skor..."
                        :min-height="'100px'"
                    />
                    <p v-if="props.form.errors.deskripsi" class="text-error-red text-xs mt-1">{{ props.form.errors.deskripsi }}</p>
                </div>

                <BaseToggle
                    :model-value="props.form.lulus"
                    label="Status lulus"
                    on-label="LULUS"
                    off-label="TIDAK LULUS"
                    @update:model-value="props.form.lulus = $event"
                />
                <p v-if="props.form.errors.lulus" class="text-error-red text-xs -mt-3">{{ props.form.errors.lulus }}</p>
            </form>
        </template>
        <template #footer>
            <BaseModalFooter>
                <div class="px-8 pb-3">
                    <BaseFormActions
                        form="form-interpretasi-skor"
                        :processing="props.form.processing"
                        @cancel="emit('close')"
                    />
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
