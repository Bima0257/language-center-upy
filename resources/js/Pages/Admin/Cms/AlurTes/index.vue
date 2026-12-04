<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import LangkahAlurTesTable from './Components/LangkahAlurTesTable.vue';
import LangkahAlurTesFormModal from './Components/LangkahAlurTesFormModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    langkah: { type: Array, default: () => [] },
});

const page = usePage();
const confirm = useConfirm();
const toast = useToast();

const showModal = ref(false);
const creating = ref(true);
const editingLangkah = ref(null);
const reordering = ref(false);
const originalOrder = ref('');

const isSuperadmin = computed(() => (page.props.auth?.roles || []).includes('superadmin'));
const permissions = computed(() => page.props.auth?.permissions || []);

function hasPermission(action) {
    return isSuperadmin.value || permissions.value.includes(`admin.cms.alur-tes.${action}`);
}

const canCreate = computed(() => hasPermission('simpan'));
const canEdit = computed(() => hasPermission('perbarui'));
const canDelete = computed(() => hasPermission('hapus'));
const canReorder = computed(() => hasPermission('urutkan'));

function formData() {
    return {
        judul: '',
        deskripsi: '',
        aktif: true,
    };
}

const form = useForm(formData());
const editForm = useForm(formData());

const modalForm = computed(() => (creating.value ? form : editForm));

watch(
    () => props.langkah,
    (langkah) => {
        originalOrder.value = langkah.map((item) => item.id).join(',');
    },
    { immediate: true },
);

function openCreate() {
    if (!canCreate.value) return;

    creating.value = true;
    editingLangkah.value = null;
    form.clearErrors();
    form.reset();
    showModal.value = true;
}

function startEdit(langkah) {
    if (!canEdit.value) return;

    creating.value = false;
    editingLangkah.value = langkah;
    editForm.clearErrors();
    editForm.judul = langkah.judul;
    editForm.deskripsi = langkah.deskripsi;
    editForm.aktif = !!langkah.aktif;
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
}

function submit() {
    if (creating.value) {
        form.post(route('admin.cms.alur-tes.simpan'), {
            preserveScroll: true,
            onSuccess: closeModal,
        });

        return;
    }

    if (!editingLangkah.value) return;

    editForm.put(route('admin.cms.alur-tes.perbarui', editingLangkah.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

async function destroy(langkah) {
    if (!canDelete.value) return;

    if (!await confirm.confirm(`Hapus langkah "${langkah.judul}"?`)) return;

    router.delete(route('admin.cms.alur-tes.hapus', langkah.id), {
        preserveScroll: true,
        onError: () => toast.error('Gagal menghapus langkah.'),
    });
}

function onReorder(event) {
    if (!canReorder.value || reordering.value) return;

    const previousIds = originalOrder.value.split(',').filter(Boolean);

    if (
        previousIds.length === 0
        || typeof event.oldIndex !== 'number'
        || typeof event.newIndex !== 'number'
    ) {
        return;
    }

    const ids = [...previousIds];
    const [moved] = ids.splice(event.oldIndex, 1);
    ids.splice(event.newIndex, 0, moved);

    if (ids.join(',') === previousIds.join(',')) return;

    reordering.value = true;

    router.post(route('admin.cms.alur-tes.urutkan'), { langkah: ids }, {
        preserveScroll: true,
        onError: () => {
            toast.error('Gagal menyimpan urutan.');
            router.reload({ only: ['langkah'] });
        },
        onFinish: () => {
            reordering.value = false;
        },
    });
}
</script>

<template>
    <Head title="CMS - Alur Tes" />
    <TataLetakDasbor
        title="Alur Tes"
        subtitle="Kelola langkah alur mengikuti tes pada landing page."
    >
        <LangkahAlurTesTable
            :langkah="props.langkah"
            :reordering="reordering"
            :can-create="canCreate"
            :can-edit="canEdit"
            :can-delete="canDelete"
            :can-reorder="canReorder"
            @create="openCreate"
            @edit="startEdit"
            @delete="destroy"
            @reorder="onReorder"
        />

        <LangkahAlurTesFormModal
            :show="showModal"
            :creating="creating"
            :form="modalForm"
            :editing-langkah="editingLangkah"
            @close="closeModal"
            @submit="submit"
        />
    </TataLetakDasbor>
</template>
