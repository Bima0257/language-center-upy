<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { IconX } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';
import BaseInputError from '@/Components/Base/BaseInputError.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    sesiLulus: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = useForm({
    sesi_ujian_id: '',
});

const pencarian = ref('');

const daftarTersaring = computed(() => {
    const kataKunci = pencarian.value.trim().toLowerCase();

    if (kataKunci === '') {
        return props.sesiLulus;
    }

    return props.sesiLulus.filter((sesi) => [
        sesi.nama,
        sesi.email,
        sesi.nomor_identitas,
        sesi.ujian,
        sesi.program_tes,
    ].some((nilai) => String(nilai || '').toLowerCase().includes(kataKunci)));
});

const sesiTerpilih = computed(
    () => props.sesiLulus.find((sesi) => String(sesi.value) === String(form.sesi_ujian_id)) || null,
);

watch(
    () => props.show,
    (show) => {
        if (!show) return;

        form.reset();
        form.clearErrors();
        pencarian.value = '';
    },
);

function formatTanggal(value) {
    if (!value) return '-';

    const tanggal = String(value).slice(0, 10);

    return new Date(`${tanggal}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function submit() {
    form.post(route('admin.sertifikat.simpan'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="2xl"
        aria-labelledby="terbitkan-sertifikat-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start justify-between gap-4 px-6 py-4">
                    <div>
                        <h2 id="terbitkan-sertifikat-title" class="text-title-lg font-semibold text-text-heading">
                            Terbitkan Sertifikat
                        </h2>
                        <p class="mt-1 text-body-md text-text-muted">
                            Pilih sesi ujian resmi yang sudah lulus dan belum memiliki sertifikat.
                        </p>
                    </div>
                    <BaseIconButton
                        :size="36"
                        aria-label="Tutup form terbitkan sertifikat"
                        @click="emit('close')"
                    >
                        <IconX :size="20" />
                    </BaseIconButton>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <div class="space-y-3 px-6 pb-6 pt-5">
                <BaseInput
                    v-model="pencarian"
                    placeholder="Cari nama, email, identitas, atau ujian..."
                />

                <div v-if="daftarTersaring.length" class="max-h-80 space-y-2 overflow-y-auto pr-1">
                    <label
                        v-for="sesi in daftarTersaring"
                        :key="sesi.value"
                        class="flex cursor-pointer items-start gap-3 rounded-xl border px-3 py-2.5 transition-colors"
                        :class="String(form.sesi_ujian_id) === String(sesi.value)
                            ? 'border-secondary bg-secondary/5'
                            : 'border-outline-variant/40 hover:bg-surface-container-low'"
                    >
                        <input
                            v-model="form.sesi_ujian_id"
                            type="radio"
                            :value="sesi.value"
                            class="mt-1 accent-secondary"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-label-md font-semibold text-text-heading">
                                {{ sesi.nama || '-' }}
                            </p>
                            <p class="truncate text-label-md text-text-muted">
                                {{ sesi.email || '-' }}
                            </p>
                            <p class="mt-1 text-label-md text-text-body">
                                {{ sesi.ujian || '-' }} · {{ sesi.program_tes || '-' }}
                            </p>
                            <p class="text-label-md text-text-muted">
                                {{ formatTanggal(sesi.diserahkan_pada) }}
                                · Skor {{ sesi.skor_total ?? '-' }}/{{ sesi.skor_total_maksimum ?? '-' }}
                            </p>
                            <p v-if="sesi.sertifikat_error" class="mt-1 text-label-md text-error-red">
                                Gagal terbit: {{ sesi.sertifikat_error }}
                            </p>
                        </div>
                    </label>
                </div>

                <p v-else class="rounded-xl bg-surface-container-low px-4 py-3 text-label-md text-text-muted">
                    Tidak ada sesi lulus yang menunggu penerbitan sertifikat.
                </p>

                <BaseInputError :message="form.errors.sesi_ujian_id" />
            </div>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex flex-wrap items-center justify-end gap-2 px-6 py-3">
                    <BaseButton variant="secondary" size="sm" type="button" @click="emit('close')">
                        Batal
                    </BaseButton>
                    <BaseButton
                        size="sm"
                        type="button"
                        :disabled="!sesiTerpilih || form.processing"
                        @click="submit"
                    >
                        {{ form.processing ? 'Menerbitkan...' : 'Terbitkan Sertifikat' }}
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
