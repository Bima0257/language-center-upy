<script setup>
import InputPilihan from '@/Pages/BankSoal/Components/InputPilihan.vue';
import PemilihKunciJawaban from '@/Pages/BankSoal/Components/PemilihKunciJawaban.vue';
import { IconInfoCircle } from '@tabler/icons-vue';

defineProps({
    form: { type: Object, required: true },
    optionKeys: { type: Array, default: () => ['A', 'B', 'C', 'D'] },
    isMaterialAudio: { type: Boolean, default: false },
    selectedPassage: { type: Object, default: null },
});

function stripHtml(html) {
    const div = document.createElement('div');
    div.innerHTML = html || '';
    return div.textContent || '';
}
</script>

<template>
    <div class="space-y-4">
        <!-- MODE LISTENING: audio dari materiSoal -->
        <div v-if="isMaterialAudio" class="bg-pastel-purple/10 border border-pastel-purple/40 rounded-2xl p-5 space-y-4">
            <p class="flex items-start gap-1.5 text-label-md text-text-muted">
                <IconInfoCircle :size="16" class="mt-0.5 text-secondary shrink-0" />
                <span>
                    Soal menggunakan audio materi soal sesuai policy section. Teks soal dan teks pilihan A/B/C/D
                    bersifat opsional — kosongkan jika peserta hanya memilih A/B/C/D dari audio.
                </span>
            </p>
            <p v-if="!selectedPassage?.url_audio" class="text-label-md text-error-red">
                Soal audio wajib memakai materi soal yang memiliki audio.
            </p>
            <p v-else class="text-label-md text-text-body">
                Audio: {{ stripHtml(selectedPassage.judul) }}
            </p>
        </div>

        <BaseFormGrid>
            <div class="sm:col-span-2">
                <label class="text-label-md font-medium text-text-heading block mb-1.5">
                    Teks Soal
                    <span v-if="!isMaterialAudio" class="text-error-red">*</span>
                    <span v-else class="font-normal text-text-muted">(Opsional)</span>
                </label>
                <BaseTextarea v-model="form.teks_soal" rows="3" :required="!isMaterialAudio" />
            </div>

            <InputPilihan
                class="sm:col-span-2"
                :form="form"
                :option-keys="optionKeys"
                :required="!isMaterialAudio"
            />

            <PemilihKunciJawaban class="sm:col-span-2" v-model="form.kunci_jawaban" :option-keys="optionKeys" />
        </BaseFormGrid>
    </div>
</template>
