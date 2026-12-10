<script setup>
import { computed, watch } from 'vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import CheckboxDropdown from './CheckboxDropdown.vue';

const props = defineProps({
    creating: { type: Boolean, default: false },
    form: { type: Object, required: true },
    programTes: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
    bankSoalTersaring: { type: Array, default: () => [] },
    formId: { type: String, default: 'form-ujian' },
    showActions: { type: Boolean, default: true },
});

const emit = defineEmits(['submit']);

const modeOptions = [
    { id: 'tryout', name: 'Try Out' },
    { id: 'official', name: 'Ujian Resmi' },
];

const lingkupOptions = [
    { id: 'umum', name: 'Semua Prodi' },
    { id: 'prodi', name: 'Prodi Tertentu' },
];

const programStudiOptions = computed(() => props.programStudi.map((programStudi) => ({
    value: programStudi.id,
    label: `${programStudi.nama} (${programStudi.kode})`,
})));

watch(
    () => props.form.lingkup,
    (lingkup) => {
        if (lingkup === 'umum') {
            props.form.program_studi_ids = [];
        }
    },
);
</script>

<template>
    <form :id="props.formId" @submit.prevent="emit('submit')" class="space-y-6">
        <BaseFormGrid>
            <div :class="{ 'sm:col-span-2': !props.creating || !props.form.program_tes_id }">
                <DropDown
                    v-model="props.form.program_tes_id"
                    :options="props.programTes"
                    label="Program Tes"
                    placeholder="Pilih program tes"
                    option-label="nama"
                    option-value="id"
                />
                <p v-if="props.form.errors.program_tes_id" class="text-error-red text-xs mt-1">{{ props.form.errors.program_tes_id }}</p>
            </div>

            <div v-if="props.creating && props.form.program_tes_id">
                <DropDown
                    v-model="props.form.bank_soal_id"
                    :options="props.bankSoalTersaring"
                    label="Bank Soal *"
                    placeholder="Pilih bank soal"
                    option-label="nama"
                    option-value="id"
                    empty-message="Belum ada bank soal aktif untuk program tes ini."
                />
                <p v-if="props.form.errors.bank_soal_id" class="text-error-red text-xs mt-1">{{ props.form.errors.bank_soal_id }}</p>
            </div>
        </BaseFormGrid>

        <div>
            <label class="text-label-md font-medium text-text-heading block mb-2">{{ props.creating ? 'Judul Soal Ujian' : 'Judul Ujian' }}</label>
            <input type="text" v-model="props.form.judul" required
                   :placeholder="props.creating ? 'Tes Bahasa 2026' : null"
                   class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20 dark:focus:ring-secondary/30" />
            <p v-if="props.creating && props.form.errors.judul" class="text-error-red text-xs mt-1">{{ props.form.errors.judul }}</p>
        </div>

        <div>
            <label class="text-label-md font-medium text-text-heading block mb-2">Deskripsi</label>
            <RichTextEditor
                v-model="props.form.deskripsi"
                placeholder="Deskripsi ujian..."
                :min-height="'120px'"
            />
            <p v-if="props.form.errors.deskripsi" class="text-error-red text-xs mt-1">{{ props.form.errors.deskripsi }}</p>
        </div>

        <BaseFormGrid>
            <div>
                <DropDown
                    v-model="props.form.mode"
                    :options="modeOptions"
                    label="Tipe"
                    option-label="name"
                    option-value="id"
                />
            </div>
            <div>
                <label class="text-label-md font-medium text-text-heading block mb-2">Durasi Total Ujian (menit)</label>
                <input type="number" v-model="props.form.durasi_menit" required min="1" max="480"
                       class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-text-body text-body-md focus:outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20 dark:focus:ring-secondary/30" />
                <p v-if="props.form.errors.durasi_menit" class="text-error-red text-xs mt-1">{{ props.form.errors.durasi_menit }}</p>
            </div>
        </BaseFormGrid>

        <div>
            <DropDown
                v-model="props.form.lingkup"
                :options="lingkupOptions"
                label="Lingkup Ujian"
                option-label="name"
                option-value="id"
            />
            <p v-if="props.form.errors.lingkup" class="text-error-red text-xs mt-1">{{ props.form.errors.lingkup }}</p>
        </div>

        <div v-if="props.form.lingkup === 'prodi'">
            <CheckboxDropdown
                v-model="props.form.program_studi_ids"
                :options="programStudiOptions"
                label="Program Studi"
                placeholder="Pilih program studi"
                search-placeholder="Cari program studi"
                empty-message="Tidak ada program studi aktif."
            />
            <p v-if="props.form.errors.program_studi_ids" class="text-error-red text-xs mt-1">{{ props.form.errors.program_studi_ids }}</p>
        </div>

        <div v-if="!props.creating">
            <BaseToggle v-model="props.form.aktif" label="Ujian aktif" />
            <p v-if="props.form.errors.aktif" class="text-error-red text-xs mt-1">{{ props.form.errors.aktif }}</p>
            <p v-if="props.form.errors.ujian" class="text-error-red text-xs mt-1">{{ props.form.errors.ujian }}</p>
        </div>

        <BaseButton
            v-if="props.showActions"
            type="submit"
            :disabled="props.form.processing || (props.creating && !props.form.bank_soal_id)"
            size="xl"
            class="w-full"
        >
            {{ props.form.processing ? 'Menyimpan...' : (props.creating ? 'Buat Soal Ujian' : 'Simpan Perubahan') }}
        </BaseButton>
    </form>
</template>
