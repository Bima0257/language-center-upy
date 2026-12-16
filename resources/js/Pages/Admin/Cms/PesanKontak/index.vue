<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, h, ref } from 'vue';
import { IconEye, IconX } from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';

const props = defineProps({
    pesanKontak: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const tableFilters = [
    {
        key: 'status',
        label: 'Status',
        options: [
            { value: 'baru', label: 'Baru' },
            { value: 'dibaca', label: 'Dibaca' },
        ],
    },
];

const initialFilters = {
    status: props.filters.status || undefined,
};

const page = usePage();
const selected = ref(null);
const showModal = ref(false);
const marking = ref(false);

const isSuperadmin = computed(() => (page.props.auth?.roles || []).includes('superadmin'));
const permissions = computed(() => page.props.auth?.permissions || []);
const canMarkRead = computed(
    () => isSuperadmin.value || permissions.value.includes('admin.cms.pesan-kontak.baca'),
);

function formatTanggal(value) {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function openDetail(pesan) {
    selected.value = pesan;
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    selected.value = null;
}

function tandaiDibaca() {
    if (!selected.value || !canMarkRead.value) return;

    marking.value = true;

    router.patch(route('admin.cms.pesan-kontak.baca', selected.value.id), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onFinish: () => {
            marking.value = false;
        },
    });
}

const columns = [
    {
        accessorKey: 'created_at',
        header: 'Tanggal',
        enableSorting: false,
        cell: info => formatTanggal(info.getValue()),
    },
    {
        accessorKey: 'nama',
        header: 'Nama',
        enableSorting: false,
        meta: { cellClass: 'font-medium text-text-heading' },
    },
    {
        accessorKey: 'email',
        header: 'Email',
        enableSorting: false,
    },
    {
        accessorKey: 'subjek_label',
        header: 'Subjek',
        enableSorting: false,
    },
    {
        accessorKey: 'dibaca_pada',
        header: 'Status',
        enableSorting: false,
        cell: info => h(
            BaseBadge,
            { variant: info.getValue() ? 'neutral' : 'warning' },
            () => (info.getValue() ? 'Dibaca' : 'Baru'),
        ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        enableSorting: false,
        meta: { align: 'center' },
        cell: info => h(
            BaseButton,
            {
                variant: 'secondary',
                iconOnly: true,
                title: 'Lihat pesan',
                'aria-label': 'Lihat pesan',
                onClick: () => openDetail(info.row.original),
            },
            () => h(IconEye, { size: 16 }),
        ),
    },
];
</script>

<template>
    <Head title="CMS - Pesan Kontak" />
    <TataLetakDasbor
        title="Pesan Kontak"
        subtitle="Pesan yang dikirim pengunjung melalui form Contact Us."
    >
        <AppDataTable
            table-key="admin-cms-pesan-kontak"
            :data="props.pesanKontak.data"
            :columns="columns"
            title="Daftar Pesan"
            searchable
            search-placeholder="Cari nama, email, atau isi pesan..."
            server-side
            :server-total-rows="props.pesanKontak.total"
            :reload-only="['pesanKontak', 'filters']"
            :filters="tableFilters"
            :initial-filters="initialFilters"
            :page-size="Number(props.pesanKontak.per_page) || 15"
            :page-size-options="[15, 25, 50, 100]"
            :column-toggle="false"
            :persist-state="false"
            empty-message="Belum ada pesan kontak."
        />

        <BaseModal
            :show="showModal"
            max-width="3xl"
            aria-labelledby="pesan-kontak-detail-title"
            @close="closeModal"
        >
            <template #header>
                <BaseModalHeader>
                    <div class="flex items-center justify-between px-6 py-4">
                        <h2 id="pesan-kontak-detail-title" class="text-headline-md font-bold text-text-heading">
                            Detail Pesan Kontak
                        </h2>
                        <BaseIconButton :size="36" aria-label="Tutup detail pesan" @click="closeModal">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </BaseModalHeader>
            </template>

            <template #default>
                <div v-if="selected" class="space-y-4 px-6 pb-6 pt-5">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <p class="text-[12px] font-medium uppercase tracking-wide text-text-muted">Nama</p>
                            <p class="mt-1 text-[14px] font-medium text-text-heading">{{ selected.nama }}</p>
                        </div>
                        <div>
                            <p class="text-[12px] font-medium uppercase tracking-wide text-text-muted">Email</p>
                            <a
                                :href="`mailto:${selected.email}`"
                                class="mt-1 inline-block break-all text-[14px] text-text-heading transition-colors hover:text-primary"
                            >
                                {{ selected.email }}
                            </a>
                        </div>
                        <div>
                            <p class="text-[12px] font-medium uppercase tracking-wide text-text-muted">Subjek</p>
                            <p class="mt-1 text-[14px] text-text-body">{{ selected.subjek_label }}</p>
                        </div>
                        <div>
                            <p class="text-[12px] font-medium uppercase tracking-wide text-text-muted">Tanggal</p>
                            <p class="mt-1 text-[14px] text-text-body">{{ formatTanggal(selected.created_at) }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-outline-variant/60 bg-surface-container-low/50 p-4">
                        <p class="whitespace-pre-line text-[14px] leading-relaxed text-text-body">
                            {{ selected.pesan }}
                        </p>
                    </div>
                </div>
            </template>

            <template #footer>
                <BaseModalFooter>
                    <div class="flex justify-end gap-2 px-6 pb-4">
                        <BaseButton variant="secondary" size="sm" @click="closeModal">
                            Tutup
                        </BaseButton>
                        <BaseButton
                            v-if="selected && !selected.dibaca_pada && canMarkRead"
                            size="sm"
                            :disabled="marking"
                            @click="tandaiDibaca"
                        >
                            {{ marking ? 'Memproses...' : 'Tandai Sudah Dibaca' }}
                        </BaseButton>
                    </div>
                </BaseModalFooter>
            </template>
        </BaseModal>
    </TataLetakDasbor>
</template>
