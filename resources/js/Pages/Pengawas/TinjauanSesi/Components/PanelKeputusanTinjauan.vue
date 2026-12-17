<script setup>
import { computed } from 'vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import FormPenghentianSesi from '@/Pages/Pengawas/TinjauanSesi/Components/FormPenghentianSesi.vue';

const props = defineProps({
    sesiUjian: { type: Object, required: true },
    form: { type: Object, required: true },
    canReview: { type: Boolean, default: false },
    canCorrect: { type: Boolean, default: false },
    canTerminate: { type: Boolean, default: false },
    terminateForm: { type: Object, default: null },
});

const emit = defineEmits(['submit', 'open-koreksi', 'terminate']);

const reviewOptions = [
    { id: 'sah', name: 'Valid' },
    { id: 'tidak_sah', name: 'Tidak Valid' },
];

const reviewStatusLabels = {
    sah: 'Valid',
    tidak_sah: 'Tidak Valid',
};

const reviewStatusVariants = {
    sah: 'success',
    tidak_sah: 'danger',
};

const sudahDitinjau = computed(() => Boolean(props.sesiUjian.ditinjau_pada));
const bisaDitinjau = computed(() => Boolean(
    props.sesiUjian.ditandai
    && ['submitted', 'terminated'].includes(props.sesiUjian.status),
));
const catatanWajib = computed(() => props.form.status_tinjauan === 'tidak_sah');

function formatDateTime(value) {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <BaseCard padding="p-4" class="h-full">
        <h2 class="mb-2 text-title-lg font-semibold text-text-heading">Keputusan Tinjauan</h2>
        <p class="mb-3 text-label-md leading-relaxed text-text-muted">
            Keputusan <strong>Valid</strong> menerbitkan sertifikat bila peserta lulus.
            Keputusan <strong>Tidak Valid</strong> mencabut sertifikat dan membuka kesempatan ujian ulang.
        </p>

        <form
            v-if="!sudahDitinjau && bisaDitinjau && canReview"
            class="space-y-3"
            @submit.prevent="emit('submit')"
        >
            <div>
                <DropDown
                    v-model="form.status_tinjauan"
                    :options="reviewOptions"
                    label="Status *"
                    placeholder="Pilih keputusan"
                    option-label="name"
                    option-value="id"
                    required
                    :invalid="Boolean(form.errors.status_tinjauan)"
                />
                <p v-if="form.errors.status_tinjauan" class="mt-1 text-xs text-error-red">
                    {{ form.errors.status_tinjauan }}
                </p>
            </div>

            <div>
                <label class="mb-1.5 block text-label-md font-medium text-text-heading">
                    Catatan{{ catatanWajib ? ' *' : ' (Opsional)' }}
                </label>
                <BaseTextarea
                    v-model="form.catatan_tinjauan"
                    rows="4"
                    maxlength="2000"
                    :required="catatanWajib"
                    :error="Boolean(form.errors.catatan_tinjauan)"
                    placeholder="Alasan dan detail keputusan..."
                />
                <p class="mt-1 text-xs text-text-muted">
                    {{ catatanWajib
                        ? 'Wajib diisi untuk keputusan tidak valid.'
                        : 'Opsional, maksimal 2000 karakter.' }}
                </p>
                <p v-if="form.errors.catatan_tinjauan" class="mt-1 text-xs text-error-red">
                    {{ form.errors.catatan_tinjauan }}
                </p>
            </div>

            <BaseButton type="submit" :disabled="form.processing" class="w-full">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Keputusan' }}
            </BaseButton>
        </form>

        <p
            v-else-if="!sudahDitinjau"
            class="rounded-xl bg-warning-container/40 px-3 py-2.5 text-label-md text-on-warning-container"
        >
            <template v-if="sesiUjian.status === 'in_progress' && sesiUjian.ditandai">
                Sesi ini telah melewati batas pelanggaran dan ditandai. Tinjau pelanggaran, lalu putuskan apakah sesi dihentikan.
            </template>
            <template v-else-if="!bisaDitinjau">
                Sesi ini hanya dapat ditinjau setelah selesai atau dihentikan dan ditandai untuk tinjauan.
            </template>
            <template v-else>
                Anda tidak memiliki izin menyimpan keputusan tinjauan.
            </template>
        </p>

        <div v-if="sudahDitinjau" class="space-y-2 border-t border-outline-variant/30 pt-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-label-md font-medium text-text-heading">Hasil Tinjauan</h3>
                <BaseBadge :variant="reviewStatusVariants[sesiUjian.status_tinjauan] || 'neutral'">
                    {{ reviewStatusLabels[sesiUjian.status_tinjauan] || sesiUjian.status_tinjauan }}
                </BaseBadge>
            </div>
            <p v-if="sesiUjian.catatan_tinjauan" class="whitespace-pre-line text-label-md leading-relaxed text-text-body">
                {{ sesiUjian.catatan_tinjauan }}
            </p>
            <p v-if="sesiUjian.peninjau_id" class="text-label-md text-text-muted">
                Oleh: {{ sesiUjian.peninjau?.name || '-' }} — {{ formatDateTime(sesiUjian.ditinjau_pada) }}
            </p>

            <BaseButton
                v-if="canCorrect"
                type="button"
                variant="secondary"
                size="sm"
                class="w-full"
                @click="emit('open-koreksi')"
            >
                Koreksi Keputusan
            </BaseButton>
        </div>

        <div
            v-if="canTerminate && terminateForm && sesiUjian.status === 'in_progress'"
            class="mt-4 border-t border-outline-variant/30 pt-4"
        >
            <FormPenghentianSesi
                :form="terminateForm"
                embedded
                @submit="emit('terminate')"
            />
        </div>
    </BaseCard>
</template>
