<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import FaqTable from './Components/FaqTable.vue';
import FaqFormModal from './Components/FaqFormModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    faq: { type: Array, default: () => [] },
});

const page = usePage();
const confirm = useConfirm();
const toast = useToast();

const showModal = ref(false);
const creating = ref(true);
const editingFaq = ref(null);
const reordering = ref(false);

const isSuperadmin = computed(() => (page.props.auth?.roles || []).includes('superadmin'));
const permissions = computed(() => page.props.auth?.permissions || []);

function hasPermission(action) {
    return isSuperadmin.value || permissions.value.includes(`admin.cms.faq.${action}`);
}

const canCreate = computed(() => hasPermission('simpan'));
const canEdit = computed(() => hasPermission('perbarui'));
const canDelete = computed(() => hasPermission('hapus'));
const canReorder = computed(() => hasPermission('urutkan'));

function formData() {
    return {
        pertanyaan: '',
        jawaban: '',
        aktif: true,
    };
}

const form = useForm(formData());
const editForm = useForm(formData());

const modalForm = computed(() => (creating.value ? form : editForm));

function openCreate() {
    if (!canCreate.value) return;

    creating.value = true;
    editingFaq.value = null;
    form.clearErrors();
    form.reset();
    showModal.value = true;
}

function startEdit(faq) {
    if (!canEdit.value) return;

    creating.value = false;
    editingFaq.value = faq;
    editForm.clearErrors();
    editForm.pertanyaan = faq.pertanyaan;
    editForm.jawaban = faq.jawaban;
    editForm.aktif = !!faq.aktif;
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
}

function submit() {
    if (creating.value) {
        form.post(route('admin.cms.faq.simpan'), {
            preserveScroll: true,
            onSuccess: closeModal,
        });

        return;
    }

    if (!editingFaq.value) return;

    editForm.put(route('admin.cms.faq.perbarui', editingFaq.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

async function destroy(faq) {
    if (!canDelete.value) return;

    if (!await confirm.confirm(`Hapus FAQ "${faq.pertanyaan}"?`)) return;

    router.delete(route('admin.cms.faq.hapus', faq.id), {
        preserveScroll: true,
        onError: () => toast.error('Gagal menghapus FAQ.'),
    });
}

function onSaveOrder(ids) {
    if (!canReorder.value || reordering.value) return;

    if (!Array.isArray(ids) || ids.length === 0) return;

    reordering.value = true;

    router.post(route('admin.cms.faq.urutkan'), { faq: ids }, {
        preserveScroll: true,
        onError: () => {
            toast.error('Gagal menyimpan urutan.');
            router.reload({ only: ['faq'] });
        },
        onFinish: () => {
            reordering.value = false;
        },
    });
}
</script>

<template>
    <Head title="CMS - FAQ" />
    <TataLetakDasbor
        title="FAQ"
        subtitle="Kelola pertanyaan umum pada landing page."
    >
        <FaqTable
            :faq="props.faq"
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

        <FaqFormModal
            :show="showModal"
            :creating="creating"
            :form="modalForm"
            :editing-faq="editingFaq"
            @close="closeModal"
            @submit="submit"
        />
    </TataLetakDasbor>
</template>
