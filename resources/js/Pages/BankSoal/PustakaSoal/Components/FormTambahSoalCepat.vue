<script setup>
import InputPilihan from '@/Pages/BankSoal/Components/InputPilihan.vue';
import PemilihKunciJawaban from '@/Pages/BankSoal/Components/PemilihKunciJawaban.vue';
import { IconHeadphones } from '@tabler/icons-vue';

defineProps({
    form: { type: Object, required: true },
    quickIsAudio: { type: Boolean, default: false },
    optionKeys: { type: Array, default: () => [] },
    formId: { type: String, default: null },
    showActions: { type: Boolean, default: true },
});

defineEmits(['save', 'cancel']);
</script>

<template>
    <form :id="formId || undefined" @submit.prevent="$emit('save')" class="space-y-5">
        <div v-if="quickIsAudio" class="rounded-xl border border-pastel-purple/40 bg-pastel-purple/10 p-4">
            <p class="flex items-start gap-1.5 text-label-md text-text-muted">
                <IconHeadphones :size="16" class="mt-0.5 shrink-0 text-secondary" />
                <span>
                    Soal audio memakai audio materi soal ini. Teks soal dan teks pilihan A/B/C/D bersifat opsional —
                    kosongkan jika peserta hanya memilih A/B/C/D dari audio.
                </span>
            </p>
        </div>
        <BaseFormGrid>
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-body-md font-medium text-text-heading">
                    Teks Soal
                    <span v-if="!quickIsAudio" class="text-error-red">*</span>
                    <span v-else class="text-label-md font-normal text-text-muted">(Opsional)</span>
                </label>
                <BaseTextarea v-model="form.teks_soal" rows="4" :required="!quickIsAudio" />
                <p v-if="form.errors.teks_soal" class="mt-1 text-xs text-error-red">
                    {{ form.errors.teks_soal }}
                </p>
            </div>

            <InputPilihan
                class="sm:col-span-2"
                :form="form"
                :option-keys="optionKeys"
                size="compact"
                :required="!quickIsAudio"
            />

            <PemilihKunciJawaban
                class="sm:col-span-2"
                v-model="form.kunci_jawaban"
                :option-keys="optionKeys"
                size="compact"
            />
        </BaseFormGrid>
        <BaseFormActions
            v-if="showActions"
            :processing="form.processing"
            @cancel="$emit('cancel')"
        />
    </form>
</template>
