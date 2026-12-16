<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import InterpretasiSkorTable from '../Components/InterpretasiSkorTable.vue';
import InterpretasiSkorFormModal from '../Components/InterpretasiSkorFormModal.vue';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
    programTes: { type: Object, required: true },
    skema: { type: Object, required: true },
    interpretasiSkor: { type: Array, default: () => [] },
    interpretasiLengkap: { type: Boolean, default: true },
    memilikiUjianAktif: { type: Boolean, default: false },
});

const confirm = useConfirm();
const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const punyaIzin = (nama) => userPermissions.value.includes(nama);
const canCreate = computed(() =>
    punyaIzin('admin.data-induk.interpretasi-skor.program-tes.tambah-massal')
    && punyaIzin('admin.data-induk.interpretasi-skor.program-tes.simpan-massal'),
);
const canEdit = computed(() => punyaIzin('admin.data-induk.interpretasi-skor.perbarui'));
const canDelete = computed(() => punyaIzin('admin.data-induk.interpretasi-skor.hapus'));
const canViewDaftar = computed(() => punyaIzin('admin.data-induk.interpretasi-skor.daftar'));
const skalaTotal = computed(() => ({
    minimum: props.skema.skala_total_minimum,
    maximum: props.skema.skala_total_maksimum,
}));

const showModal = ref(false);
const editingInterpretasi = ref(null);
const editForm = useForm({
    skema_penilaian_id: props.skema.id,
    program_tes_id: props.programTes.id,
    skor_minimum: '',
    skor_maksimum: '',
    tingkat_cefr: '',
    label_tingkat: '',
    lulus: true,
    deskripsi: '',
});

function goToBulkCreate() {
    if (!canCreate.value || props.memilikiUjianAktif) return;

    router.visit(route('admin.data-induk.interpretasi-skor.program-tes.tambah-massal', {
        programTes: props.programTes.id,
    }));
}

function startEdit(interp) {
    if (!canEdit.value || props.memilikiUjianAktif) return;
    editingInterpretasi.value = interp;
    editForm.reset();
    editForm.clearErrors();
    editForm.skema_penilaian_id = props.skema.id;
    editForm.program_tes_id = props.programTes.id;
    editForm.skor_minimum = interp.skor_minimum;
    editForm.skor_maksimum = interp.skor_maksimum;
    editForm.tingkat_cefr = interp.tingkat_cefr;
    editForm.label_tingkat = interp.label_tingkat;
    editForm.lulus = !!interp.lulus;
    editForm.deskripsi = interp.deskripsi || '';
    showModal.value = true;
}

function saveEdit() {
    if (!canEdit.value || props.memilikiUjianAktif || !editingInterpretasi.value) return;

    editForm.put(route('admin.data-induk.interpretasi-skor.perbarui', editingInterpretasi.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

function closeModal() {
    showModal.value = false;
}

async function destroy(interp) {
    if (!canDelete.value || props.memilikiUjianAktif) return;

    if (!await confirm.confirm(
        `Hapus interpretasi ${interp.tingkat_cefr} (${interp.skor_minimum}-${interp.skor_maksimum})? `
        + 'Rentang interpretasi dapat menjadi tidak lengkap dan ujian tidak dapat dimulai sampai rentang dilengkapi.',
    )) return;
    router.delete(route('admin.data-induk.interpretasi-skor.hapus', interp.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Interpretasi Skor - ${props.programTes.nama}`" />
    <TataLetakDasbor
        :title="`Interpretasi Skor - ${props.programTes.nama}`"
        :subtitle="`Kelola rentang interpretasi skor pada ${props.programTes.nama}`"
        :back-href="canViewDaftar ? route('admin.data-induk.interpretasi-skor.daftar') : null"
    >
        <BaseCard class="mb-6">
            <p class="text-label-md text-text-muted">Skema Penilaian</p>
            <p class="mt-1 text-title-lg font-semibold text-text-heading">{{ props.programTes.nama }}</p>
            <p class="mt-3 text-label-md text-text-muted">
                Total skala: {{ props.skema.skala_total_minimum ?? '—' }}–{{ props.skema.skala_total_maksimum ?? '—' }}.
                {{ props.interpretasiSkor.length }} rentang interpretasi. Perubahan berlaku untuk sesi ujian baru; hasil ujian lama tetap memakai snapshot.
            </p>
            <p v-if="props.memilikiUjianAktif" class="mt-2 text-label-md text-text-muted">
                Program tes dipakai ujian aktif — interpretasi skor dikunci.
            </p>

            <p v-if="!props.interpretasiLengkap" class="mt-2 rounded-xl bg-warning-container px-4 py-3 text-label-md text-on-warning-container">
                Interpretasi skor belum mencakup seluruh total skor. Ujian tidak dapat dimulai sampai rentang interpretasi dilengkapi.
            </p>
        </BaseCard>

        <InterpretasiSkorTable
            :interpretasi-skor="props.interpretasiSkor"
            :locked="props.memilikiUjianAktif"
            :can-create="canCreate"
            :can-edit="canEdit"
            :can-delete="canDelete"
            @create="goToBulkCreate"
            @edit="startEdit"
            @delete="destroy"
        />

        <InterpretasiSkorFormModal
            :show="showModal"
            editing
            :form="editForm"
            :program-tes="props.programTes"
            :skala-total="skalaTotal"
            @close="closeModal"
            @submit="saveEdit"
        />
    </TataLetakDasbor>
</template>
