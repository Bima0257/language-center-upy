<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import KeunggulanTable from './Components/KeunggulanTable.vue';
import KeunggulanFormModal from './Components/KeunggulanFormModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    keunggulan: { type: Array, default: () => [] },
    ikonOptions: { type: Array, default: () => [] },
});

const page = usePage();
const confirm = useConfirm();
const toast = useToast();

const showModal = ref(false);
const creating = ref(true);
const editingKeunggulan = ref(null);
const reordering = ref(false);

const isSuperadmin = computed(() => (page.props.auth?.roles || []).includes('superadmin'));
const permissions = computed(() => page.props.auth?.permissions || []);

function hasPermission(action) {
    return isSuperadmin.value || permissions.value.includes(`admin.cms.keunggulan.${action}`);
}

const canCreate = computed(() => hasPermission('simpan'));
const canEdit = computed(() => hasPermission('perbarui'));
const canDelete = computed(() => hasPermission('hapus'));
const canReorder = computed(() => hasPermission('urutkan'));

function formData() {
    return {
        judul: '',
        deskripsi: '',
        ikon: 'device-laptop',
        aktif: true,
    };
}

const form = useForm(formData());
const editForm = useForm(formData());

const modalForm = computed(() => (creating.value ? form : editForm));

function openCreate() {
    if (!canCreate.value) return;

    creating.value = true;
    editingKeunggulan.value = null;
    form.clearErrors();
    form.reset();
    showModal.value = true;
}

function startEdit(keunggulan) {
    if (!canEdit.value) return;

    creating.value = false;
    editingKeunggulan.value = keunggulan;
    editForm.clearErrors();
    editForm.judul = keunggulan.judul;
    editForm.deskripsi = keunggulan.deskripsi;
    editForm.ikon = keunggulan.ikon;
    editForm.aktif = !!keunggulan.aktif;
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
}

function submit() {
    if (creating.value) {
        form.post(route('admin.cms.keunggulan.simpan'), {
            preserveScroll: true,
            onSuccess: closeModal,
        });

        return;
    }

    if (!editingKeunggulan.value) return;

    editForm.put(route('admin.cms.keunggulan.perbarui', editingKeunggulan.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

async function destroy(keunggulan) {
    if (!canDelete.value) return;

    if (!await confirm.confirm(`Hapus keunggulan "${keunggulan.judul}"?`)) return;

    router.delete(route('admin.cms.keunggulan.hapus', keunggulan.id), {
        preserveScroll: true,
        onError: () => toast.error('Gagal menghapus keunggulan.'),
    });
}

function onSaveOrder(ids) {
    if (!canReorder.value || reordering.value) return;

    if (!Array.isArray(ids) || ids.length === 0) return;

    reordering.value = true;

    router.post(route('admin.cms.keunggulan.urutkan'), { keunggulan: ids }, {
        preserveScroll: true,
        onError: () => {
            toast.error('Gagal menyimpan urutan.');
            router.reload({ only: ['keunggulan'] });
        },
        onFinish: () => {
            reordering.value = false;
        },
    });
}
</script>

<template>
    <Head title="CMS - Keunggulan Platform" />
    <TataLetakDasbor
        title="Keunggulan Platform"
        subtitle="Kelola keunggulan platform pada landing page."
    >
        <KeunggulanTable
            :keunggulan="props.keunggulan"
            :reordering="reordering"
            :can-create="canCreate"
            :can-edit="canEdit"
            :can-delete="canDelete"
            :can-reorder="canReorder"
            @create="openCreate"
            @edit="startEdit"
            @delete="destroy"
            @save-order="onSaveOrder"
        />

        <KeunggulanFormModal
            :show="showModal"
            :creating="creating"
            :form="modalForm"
            :editing-keunggulan="editingKeunggulan"
            :ikon-options="props.ikonOptions"
            @close="closeModal"
            @submit="submit"
        />
    </TataLetakDasbor>
</template>
