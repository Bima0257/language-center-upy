<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import FormPeriodeUjian from '@/Pages/Admin/PeriodeUjian/Components/FormPeriodeUjian.vue';
import { toDateInput } from '@/utils/tanggal';

const props = defineProps({
    periodeUjian: { type: Object, required: true },
});

const form = useForm({
    judul: props.periodeUjian.judul,
    tanggal_mulai: toDateInput(props.periodeUjian.tanggal_mulai),
    tanggal_selesai: toDateInput(props.periodeUjian.tanggal_selesai),
    aktif: props.periodeUjian.aktif,
});

function submit() {
    form.put(route('admin.periode-ujian.perbarui', props.periodeUjian.id));
}
</script>

<template>
    <Head title="Ubah Periode Ujian" />
    <TataLetakDasbor
        title="Ubah Periode Ujian"
        subtitle="Perbarui periode dan slotUjian ujian"
        :back-href="route('admin.periode-ujian.detail', periodeUjian.id)"
        back-label="Detail Periode"
    >
        <div class="max-w-2xl mx-auto">
            <BaseCard padding="p-8">
                <FormPeriodeUjian :form="form" @submit="submit" />
            </BaseCard>
        </div>
    </TataLetakDasbor>
</template>
