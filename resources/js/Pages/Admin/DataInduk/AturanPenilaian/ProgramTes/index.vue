<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import AturanPenilaianTable from '../Components/AturanPenilaianTable.vue';
import SimulasiPenilaianCard from '../Components/SimulasiPenilaianCard.vue';
import { computed } from 'vue';

const props = defineProps({
    programTes: { type: Object, required: true },
    skema: { type: Object, required: true },
    aturanPenilaian: { type: Array, default: () => [] },
    interpretasiSkor: { type: Array, default: () => [] },
    interpretasiLengkap: { type: Boolean, default: true },
    total: { type: Object, default: () => ({ minimum: 0, maksimum: 0 }) },
    memilikiUjianAktif: { type: Boolean, default: false },
});

const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const canViewForm = computed(() =>
    userPermissions.value.includes('admin.data-induk.aturan-penilaian.skema.section.ubah'),
);
const canViewInterpretasi = computed(() =>
    userPermissions.value.includes('admin.data-induk.interpretasi-skor.program-tes.daftar'),
);
const canSimulasi = computed(() =>
    userPermissions.value.includes('admin.data-induk.aturan-penilaian.skema.simulasi'),
);
const aturanTerkonfigurasi = computed(() => (
    props.aturanPenilaian.filter((aturan) => aturan.terkonfigurasi)
));
const aturanPerluPerhatian = computed(() => (
    aturanTerkonfigurasi.value.filter((aturan) => (
        Number(aturan.jumlah_soal_maksimum_bank || 0) > Number(aturan.skor_mentah_maksimum || 0)
    ))
));

function bukaInterpretasi() {
    if (!canViewInterpretasi.value) return;

    router.get(route('admin.data-induk.interpretasi-skor.program-tes.daftar', props.programTes.id));
}

function ubahUrl(rule) {
    return route('admin.data-induk.aturan-penilaian.skema.section.ubah', {
        skema: props.skema.id,
        section: rule.section_id,
    });
}
</script>

<template>
    <Head :title="`Aturan Penilaian - ${props.programTes.nama}`" />
    <TataLetakDasbor
        :title="`Aturan Penilaian - ${props.programTes.nama}`"
        :subtitle="`Kelola skema penilaian pada ${props.programTes.nama}`"
        :back-href="route('admin.data-induk.aturan-penilaian.daftar')"
    >
        <BaseCard class="mb-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-label-md text-text-muted">Skema Penilaian</p>
                    <p class="mt-1 text-title-lg font-semibold text-text-heading">{{ props.programTes.nama }}</p>
                </div>

                <BaseButton
                    v-if="canViewInterpretasi"
                    variant="secondary"
                    size="sm"
                    @click="bukaInterpretasi"
                >
                    Interpretasi Skor
                </BaseButton>
            </div>

            <div class="mt-4 flex flex-wrap gap-4 text-label-md text-text-muted">
                <span>Total skala: {{ props.total.minimum }}–{{ props.total.maksimum }}</span>
                <span>Interpretasi: {{ props.interpretasiSkor.length }} rentang</span>
            </div>

            <p class="mt-3 text-label-md text-text-muted">
                Perubahan aturan berlaku untuk sesi ujian baru; hasil ujian lama tetap memakai snapshot.
            </p>

            <p v-if="props.memilikiUjianAktif" class="mt-2 text-label-md text-text-muted">
                Program tes dipakai ujian aktif — aturan penilaian dikunci.
            </p>

            <p v-if="!props.interpretasiLengkap" class="mt-2 rounded-xl bg-warning-container px-4 py-3 text-label-md text-on-warning-container">
                Interpretasi skor belum mencakup seluruh total skor. Ujian tidak dapat dimulai sampai rentang interpretasi dilengkapi.
            </p>

            <p v-if="aturanPerluPerhatian.length" class="mt-2 rounded-xl bg-warning-container px-4 py-3 text-label-md text-on-warning-container">
                Raw maksimum lebih kecil dari jumlah soal terbanyak pada bank soal untuk section
                {{ aturanPerluPerhatian.map((aturan) => aturan.nama_section).join(', ') }}.
                Ujian tidak dapat diaktifkan atau dimulai sampai aturan atau jumlah soal disesuaikan.
            </p>

            <p class="mt-2 text-label-md text-text-muted">
                Raw = jumlah jawaban benar pada section; skor skala = nilai hasil konversi.
            </p>
        </BaseCard>

        <AturanPenilaianTable
            :aturan-penilaian="props.aturanPenilaian"
            :ubah-url="ubahUrl"
            :locked="props.memilikiUjianAktif"
            :can-edit="canViewForm"
        />

        <SimulasiPenilaianCard
            v-if="canSimulasi && aturanTerkonfigurasi.length"
            class="mt-6"
            :skema="props.skema"
            :aturan-penilaian="props.aturanPenilaian"
        />
    </TataLetakDasbor>
</template>
