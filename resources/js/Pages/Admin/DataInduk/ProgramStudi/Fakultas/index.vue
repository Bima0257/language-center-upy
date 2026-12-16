<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import ProgramStudiFormModal from '../Components/ProgramStudiFormModal.vue';
import ProgramStudiTable from '../Components/ProgramStudiTable.vue';
import { computed, ref } from 'vue';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
    fakultas: { type: Object, required: true },
    programStudi: { type: Array, default: () => [] },
});

const confirm = useConfirm();
const page = usePage();
const showModal = ref(false);
const editingProgramStudi = ref(null);

const userPermissions = computed(() => page.props.auth?.permissions || []);
const hasPermission = (permission) => userPermissions.value.includes(permission);
const canCreate = computed(() =>
    props.fakultas.aktif && hasPermission('admin.data-induk.program-studi.fakultas.simpan-massal'),
);
const canEdit = computed(() => hasPermission('admin.data-induk.program-studi.perbarui'));
const canDelete = computed(() => hasPermission('admin.data-induk.program-studi.hapus'));

const editForm = useForm({
    fakultas_id: props.fakultas.id,
    nama: '',
    kode: '',
    aktif: true,
});

function goToBulkCreate() {
    if (!canCreate.value) return;

    router.visit(route('admin.data-induk.program-studi.fakultas.tambah-massal', props.fakultas.id));
}

function startEdit(programStudi) {
    if (!canEdit.value) return;

    editingProgramStudi.value = programStudi;
    editForm.clearErrors();
    editForm.reset();
    editForm.fakultas_id = props.fakultas.id;
    editForm.nama = programStudi.nama;
    editForm.kode = programStudi.kode;
    editForm.aktif = !!programStudi.aktif;
    showModal.value = true;
}

function saveEdit() {
    if (!canEdit.value) return;

    editForm.put(route('admin.data-induk.program-studi.perbarui', editingProgramStudi.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

function closeModal() {
    showModal.value = false;
}

async function destroy(programStudi) {
    if (!canDelete.value) return;
    if (!await confirm.confirm(`Hapus prodi "${programStudi.nama}"?`)) return;
    router.delete(route('admin.data-induk.program-studi.hapus', programStudi.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Program Studi - ${props.fakultas.nama}`" />
    <TataLetakDasbor
        :title="`Program Studi - ${props.fakultas.nama}`"
        :subtitle="`Kelola program studi pada ${props.fakultas.nama}`"
        :back-href="route('admin.data-induk.program-studi.daftar')"
    >
        <div
            v-if="!props.fakultas.aktif"
            class="mb-4 rounded-xl border border-warning/30 bg-warning-container/60 px-4 py-3 text-label-md text-on-warning-container"
        >
            Fakultas nonaktif. Aktifkan fakultas terlebih dahulu untuk menambah atau mengaktifkan program studi.
        </div>

        <ProgramStudiTable
            :program-studi="props.programStudi"
            :can-create="canCreate"
            :can-edit="canEdit"
            :can-delete="canDelete"
            @create="goToBulkCreate"
            @edit="startEdit"
            @delete="destroy"
        />

        <ProgramStudiFormModal
            :show="showModal"
            :form="editForm"
            :fakultas="[props.fakultas]"
            lock-faculty
            :fakultas-aktif="props.fakultas.aktif"
            @close="closeModal"
            @submit="saveEdit"
        />
    </TataLetakDasbor>
</template>
