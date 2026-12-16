<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import FormUjian from '@/Pages/Admin/Ujian/Components/FormUjian.vue';
import { computed, watch } from 'vue';

const props = defineProps({
    programTes: { type: Array, default: () => [] },
    bankSoal: { type: Array, default: () => [] },
    bankDenganSection: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
});

const form = useForm({
    program_tes_id: '',
    bank_soal_id: '',
    judul: '',
    deskripsi: '',
    mode: 'tryout',
    pelaksanaan: 'online',
    durasi_menit: 0,
    lingkup: 'umum',
    program_studi_ids: [],
});

const bankSoalTersaring = computed(() => {
    if (!form.program_tes_id) return [];
    return props.bankSoal.filter(
        (b) => String(b.program_tes_id) === String(form.program_tes_id) && b.aktif,
    );
});

watch(() => form.program_tes_id, () => {
        form.bank_soal_id = '';
});

function submit() {
    form.post(route('admin.ujian.simpan'));
}
</script>

<template>
    <Head title="Buat Soal Ujian" />
    <TataLetakDasbor
        title="Buat Soal Ujian"
        subtitle="Buat ujian baru dari bank soal yang tersedia"
        :back-href="route('admin.ujian.daftar')"
        back-label="Daftar Ujian"
    >
        <div class="max-w-2xl mx-auto">
            <BaseCard padding="p-8">
                <FormUjian
                    :form="form"
                    :program-tes="programTes"
                    :bank-soal-tersaring="bankSoalTersaring"
                    :bank-dengan-section="bankDenganSection"
                    :program-studi="programStudi"
                    creating
                    @submit="submit"
                />
            </BaseCard>
        </div>
    </TataLetakDasbor>
</template>
