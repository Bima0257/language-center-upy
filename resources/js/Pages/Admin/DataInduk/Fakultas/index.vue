<script setup>
import { Head, useForm, router, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import FakultasFormModal from './Components/FakultasFormModal.vue';
import FakultasTable from './Components/FakultasTable.vue';
import { computed, ref } from 'vue';
import { useConfirm } from '@/Composables/useConfirm';

defineProps({
    fakultas: { type: Array, default: () => [] },
});

const page = usePage();
const confirm = useConfirm();

const userPermissions = computed(() => page.props.auth?.permissions || []);
const canCreate = computed(() => userPermissions.value.includes('admin.data-induk.fakultas.simpan'));
const canEdit = computed(() => userPermissions.value.includes('admin.data-induk.fakultas.perbarui'));
const canDelete = computed(() => userPermissions.value.includes('admin.data-induk.fakultas.hapus'));

const form = useForm({
    nama: '',
    kode: '',
    aktif: true,
});

const editForm = useForm({
    nama: '',
    kode: '',
    aktif: true,
});

const showModal = ref(false);
const creating = ref(false);
const editingFaculty = ref(null);

const modalForm = computed(() => creating.value ? form : editForm);

function openCreate() {
    if (!canCreate.value) return;

    creating.value = true;
    editingFaculty.value = null;
    form.clearErrors();
    form.reset();
    showModal.value = true;
}

function submit() {
    if (!canCreate.value) return;

    form.post(route('admin.data-induk.fakultas.simpan'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            closeModal();
        },
    });
}

function startEdit(fakultas) {
    if (!canEdit.value) return;

    creating.value = false;
    editingFaculty.value = fakultas;
    editForm.clearErrors();
    editForm.reset();
    editForm.nama = fakultas.nama;
    editForm.kode = fakultas.kode;
    editForm.aktif = !!fakultas.aktif;
    showModal.value = true;
}

function saveEdit() {
    if (!canEdit.value) return;

    editForm.put(route('admin.data-induk.fakultas.perbarui', editingFaculty.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

function closeModal() {
    showModal.value = false;
}

async function destroy(fakultas) {
    if (!canDelete.value) return;
    if (!await confirm.confirm(`Hapus fakultas "${fakultas.nama}"?`)) return;
    router.delete(route('admin.data-induk.fakultas.hapus', fakultas.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Data Induk - Fakultas" />
    <TataLetakDasbor title="Data Induk Fakultas" subtitle="Kelola data fakultas">
        <FakultasTable
            :fakultas="fakultas"
            :can-create="canCreate"
            :can-edit="canEdit"
            :can-delete="canDelete"
            @create="openCreate"
            @edit="startEdit"
            @delete="destroy"
        />
        <FakultasFormModal
            :show="showModal"
            :creating="creating"
            :form="modalForm"
            @close="closeModal"
            @submit="creating ? submit() : saveEdit()"
        />
    </TataLetakDasbor>
</template>
