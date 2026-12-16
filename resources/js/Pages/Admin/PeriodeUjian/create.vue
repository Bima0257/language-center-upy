<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import FormPeriodeUjian from '@/Pages/Admin/PeriodeUjian/Components/FormPeriodeUjian.vue';

const props = defineProps({
    ujian: { type: Object, required: true },
});

const form = useForm({
    judul: '',
    tanggal_mulai: '',
    tanggal_selesai: '',
});

function submit() {
    form.post(route('admin.periode-ujian.simpan', props.ujian.id));
}
</script>

<template>
    <Head title="Buat Periode Ujian" />
    <TataLetakDasbor
        title="Buat Periode Ujian"
        subtitle="Buat periode ujian baru beserta slotnya"
        :back-href="route('admin.periode-ujian.daftar', { program_tes_id: ujian.program_tes_id, ujian_id: ujian.id, pelaksanaan: ujian.pelaksanaan })"
        back-label="Penjadwalan"
    >
        <div class="max-w-2xl mx-auto">
            <BaseCard padding="p-8">
                <FormPeriodeUjian :form="form" creating @submit="submit" />
            </BaseCard>
        </div>
    </TataLetakDasbor>
</template>
