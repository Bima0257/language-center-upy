<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseFieldLabel from '@/Components/Base/BaseFieldLabel.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';
import BaseInputError from '@/Components/Base/BaseInputError.vue';

const props = defineProps({
    skema: { type: Object, required: true },
    aturanPenilaian: { type: Array, default: () => [] },
});

const page = usePage();
const aturanTerkonfigurasi = computed(() => props.aturanPenilaian.filter((aturan) => aturan.terkonfigurasi));
const simulasi = computed(() => page.props.flash?.simulasi || null);

const form = useForm({
    jumlah_benar: Object.fromEntries(
        props.aturanPenilaian
            .filter((aturan) => aturan.terkonfigurasi)
            .map((aturan) => [aturan.section_id, 0]),
    ),
});

function submit() {
    if (aturanTerkonfigurasi.value.length === 0) return;

    form.post(route('admin.data-induk.aturan-penilaian.skema.simulasi', props.skema.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <BaseCard>
        <div class="mb-4">
            <h2 class="text-title-lg font-semibold text-text-heading">Simulasi Penilaian</h2>
            <p class="mt-1 text-body-md text-text-muted">
                Masukkan jumlah jawaban benar per section untuk melihat skor konversi, total, dan interpretasi.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <div v-for="aturan in aturanTerkonfigurasi" :key="aturan.section_id">
                    <BaseFieldLabel :for="`simulasi-${aturan.section_id}`" required>
                        {{ aturan.nama_section }} (0–{{ aturan.skor_mentah_maksimum }})
                    </BaseFieldLabel>
                    <BaseInput
                        :id="`simulasi-${aturan.section_id}`"
                        v-model.number="form.jumlah_benar[aturan.section_id]"
                        type="number"
                        min="0"
                        :max="aturan.skor_mentah_maksimum"
                        :error="Boolean(form.errors[`jumlah_benar.${aturan.section_id}`])"
                    />
                    <BaseInputError :message="form.errors[`jumlah_benar.${aturan.section_id}`]" />
                </div>
            </div>

            <div class="flex justify-end">
                <BaseButton type="submit" size="sm" :disabled="form.processing">
                    {{ form.processing ? 'Menghitung...' : 'Hitung Simulasi' }}
                </BaseButton>
            </div>
        </form>

        <div v-if="simulasi" class="mt-6 rounded-xl border border-outline-variant/40 bg-surface-container-low p-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <div
                    v-for="baris in simulasi.hasil"
                    :key="baris.section_id"
                    class="rounded-lg bg-surface-white px-3 py-2"
                >
                    <p class="text-label-md text-text-muted">{{ baris.nama_section }}</p>
                    <p class="text-body-md font-semibold text-text-heading">
                        {{ baris.jumlah_benar }} benar → skor {{ baris.skor_skala }}
                    </p>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-outline-variant/40 pt-4">
                <div>
                    <p class="text-label-md text-text-muted">Total Skor</p>
                    <p class="text-title-lg font-bold text-text-heading">
                        {{ simulasi.total }} / {{ simulasi.total_maksimum }}
                    </p>
                </div>
                <div v-if="simulasi.interpretasi">
                    <p class="text-label-md text-text-muted">Interpretasi</p>
                    <p class="text-body-md font-semibold text-text-heading">
                        {{ simulasi.interpretasi.tingkat_cefr }} — {{ simulasi.interpretasi.label_tingkat }}
                    </p>
                </div>
                <BaseBadge :variant="simulasi.lulus ? 'success' : 'danger'">
                    {{ simulasi.lulus ? 'Lulus' : 'Tidak Lulus' }}
                </BaseBadge>
            </div>
        </div>
    </BaseCard>
</template>
