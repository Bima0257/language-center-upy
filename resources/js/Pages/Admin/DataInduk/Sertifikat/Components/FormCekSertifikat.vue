<script setup>
import { ref, watch } from 'vue';
import { IconSearch } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';

const props = defineProps({
    nomor: { type: String, default: '' },
    mencari: { type: Boolean, default: false },
    flat: { type: Boolean, default: false },
});

const emit = defineEmits(['cari']);

const nomorSertifikat = ref(props.nomor);

watch(
    () => props.nomor,
    (nomor) => {
        nomorSertifikat.value = nomor;
    },
);

function cari() {
    const nomor = nomorSertifikat.value.trim();

    if (nomor === '') {
        return;
    }

    emit('cari', nomor);
}
</script>

<template>
    <div
        :class="
            props.flat
                ? ''
                : 'rounded-2xl border border-outline-variant/40 bg-surface-white p-6 shadow-standard'
        "
    >
        <h2
            v-if="!props.flat"
            class="text-title-lg font-bold text-text-heading"
        >
            Cek Sertifikat Manual
        </h2>
        <p v-if="!props.flat" class="mt-1 text-body-md text-text-muted">
            Masukkan nomor sertifikat untuk memeriksa keasliannya.
        </p>

        <form
            :class="props.flat ? 'space-y-3' : 'mt-4 space-y-3'"
            @submit.prevent="cari"
        >
            <div>
                <label
                    for="nomor-sertifikat"
                    class="mb-2 block text-label-md font-medium text-text-heading"
                >
                    Nomor Sertifikat
                </label>
                <BaseInput
                    id="nomor-sertifikat"
                    v-model="nomorSertifikat"
                    size="sm"
                    maxlength="100"
                    :leading-icon="IconSearch"
                    placeholder="Masukkan nomor sertifikat"
                    autocomplete="off"
                />
                <p class="mt-1.5 text-xs leading-relaxed text-text-muted">
                    Nomor sertifikat dapat ditemukan pada dokumen sertifikat
                    Anda.
                </p>
            </div>
            <BaseButton
                type="submit"
                shape="rounded"
                :disabled="mencari || nomorSertifikat.trim() === ''"
            >
                <IconSearch :size="16" />
                {{ mencari ? 'Memeriksa...' : 'Cek Sertifikat' }}
            </BaseButton>
        </form>
    </div>
</template>
