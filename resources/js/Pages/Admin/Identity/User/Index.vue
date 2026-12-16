<script setup>
import { computed, h, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import AppDataTable from '@/Components/Ui/AppDataTable.vue';
import AppTabs from '@/Components/Ui/AppTabs.vue';
import DetailField from '@/Components/Ui/DetailField.vue';
import DetailFieldRow from '@/Components/Ui/DetailFieldRow.vue';
import DetailModalShell from '@/Components/Ui/DetailModalShell.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCheckboxGroup from '@/Components/Base/BaseCheckboxGroup.vue';
import BaseFieldLabel from '@/Components/Base/BaseFieldLabel.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';
import BaseInputError from '@/Components/Base/BaseInputError.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';
import BaseToggle from '@/Components/Base/BaseToggle.vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import PasswordStrengthCheck from '@/Components/Shared/PasswordStrengthCheck.vue';
import { useConfirm } from '@/Composables/useConfirm';
import {
    jenisPesertaLabel,
    jenisPesertaOptions,
    labelIdentitasPeserta,
} from '@/constants/jenisPeserta';
import { jenisKelaminOptions, labelJenisKelamin } from '@/constants/jenisKelamin';
import { IconEdit, IconEye, IconPlus, IconTrash } from '@tabler/icons-vue';

const props = defineProps({
    users: { type: Object, required: true },
    userCounts: { type: Object, default: () => ({}) },
    roles: { type: Array, default: () => [] },
    programStudis: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const confirm = useConfirm();
const activeTab = computed(() => props.filters?.tab || 'admin');

const tabs = [
    { value: 'admin', label: 'Admin' },
    { value: 'peserta', label: 'Peserta' },
    { value: 'custom', label: 'Custom' },
];

const tableFilters = computed(() => [
    ...(activeTab.value === 'peserta'
        ? []
        : [{
            key: 'role_names',
            label: 'Role',
            allOption: true,
            options: props.roles.map(role => ({ value: role.name, label: role.name })),
        }]),
    {
        key: 'status',
        label: 'Status',
        allOption: true,
        options: [
            { value: 'true', label: 'Aktif' },
            { value: 'false', label: 'Nonaktif' },
        ],
    },
    {
        key: 'jenis_peserta',
        label: 'Jenis Peserta',
        allOption: true,
        options: jenisPesertaOptions,
    },
    {
        key: 'program_studi_id',
        label: 'Program Studi',
        allOption: true,
        options: props.programStudis,
    },
]);

const showForm = ref(false);
const editingUser = ref(null);
const showDetail = ref(false);
const detailUser = ref(null);
const showRoles = ref(false);
const selectedRoles = ref([]);

const detailJenisPeserta = computed(() => detailUser.value?.jenis_peserta || null);
const detailAdalahPeserta = computed(() => (detailUser.value?.role_names || []).includes('peserta'));
const detailMemerlukanAkademik = computed(
    () => detailAdalahPeserta.value && ['mahasiswa', 'dosen'].includes(detailJenisPeserta.value),
);
const detailMemerlukanTahun = computed(
    () => detailAdalahPeserta.value && detailJenisPeserta.value === 'mahasiswa',
);

const detailRows = computed(() => {
    const user = detailUser.value;

    if (!user) return [];

    const rows = [
        [
            { label: 'Nama', value: tampilNilai(user.name) },
            { label: 'Username', value: user.username ? `@${user.username}` : '—' },
        ],
        [
            { label: 'Email', value: tampilNilai(user.email) },
            { label: 'Terakhir Login', value: tampilNilai(user.last_login) },
        ],
    ];

    if (!detailAdalahPeserta.value) {
        rows.push(
            [{ label: 'Role', type: 'roles' }],
            [{ label: 'Status Akun', type: 'status-akun' }],
        );

        return rows;
    }

    rows.push([
        {
            label: 'Jenis Peserta',
            value: detailJenisPeserta.value
                ? (jenisPesertaLabel[detailJenisPeserta.value] || detailJenisPeserta.value)
                : '—',
        },
        {
            label: 'Jenis Kelamin',
            value: user.jenis_kelamin_label || labelJenisKelamin(user.jenis_kelamin),
        },
    ]);

    rows.push([
        {
            label: labelIdentitasPeserta(detailJenisPeserta.value),
            value: tampilNilai(user.nomor_identitas),
        },
    ]);

    if (detailMemerlukanAkademik.value) {
        rows.push([
            { label: 'Fakultas', value: tampilNilai(user.fakultas_nama) },
            { label: 'Program Studi', value: tampilNilai(user.program_studi_nama) },
        ]);
    }

    const detailSpesifik = detailMemerlukanTahun.value
        ? { label: 'Tahun Angkatan', value: tampilNilai(user.tahun_mulai) }
        : null;

    rows.push(
        [
            ...(detailSpesifik ? [detailSpesifik] : []),
            { label: 'Role', type: 'roles' },
        ],
        [
            { label: 'Status Akun', type: 'status-akun' },
            { label: 'Status Identitas', type: 'status-identitas' },
        ],
    );

    return rows;
});

const form = useForm({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    status: true,
    role_ids: [],
    jenis_peserta: 'mahasiswa',
    jenis_kelamin: '',
    nomor_identitas: '',
    program_studi_id: null,
    tahun_mulai: '',
    _query: {},
});

const roleOptions = computed(() => props.roles.map(role => ({ value: role.id, label: role.name })));
const roleNames = computed(() => Object.fromEntries(props.roles.map(role => [role.id, role.name])));
const isPesertaRole = computed(() => form.role_ids.some(id => roleNames.value[id] === 'peserta'));
const formJenisPeserta = computed(() => form.jenis_peserta || 'mahasiswa');
const memerlukanAkademik = computed(() => isPesertaRole.value && ['mahasiswa', 'dosen'].includes(formJenisPeserta.value));
const memerlukanTahun = computed(() => isPesertaRole.value && formJenisPeserta.value === 'mahasiswa');
const labelIdentitas = computed(() => labelIdentitasPeserta(formJenisPeserta.value));

watch(() => form.jenis_peserta, (jenisBaru) => {
    if (jenisBaru === 'dosen') {
        form.tahun_mulai = '';
    }
});

function switchTab(tab) {
    router.get(route('admin.identity.users.index'), {
        tab,
        per_page: props.filters?.per_page || 10,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function openCreate() {
    router.visit(route('admin.identity.users.create'));
}

function tampilNilai(value) {
    return value === null || value === undefined || value === ''
        ? '—'
        : value;
}

function openDetail(user) {
    detailUser.value = user;
    showDetail.value = true;
}

function closeDetail() {
    showDetail.value = false;
    detailUser.value = null;
}

function openEdit(user) {
    editingUser.value = user;
    form.clearErrors();
    form.name = user.name || '';
    form.username = user.username || '';
    form.email = user.email || '';
    form.password = '';
    form.password_confirmation = '';
    form.status = Boolean(user.status);
    form.role_ids = (user.roles || []).map(role => role.id);
    form.jenis_peserta = user.jenis_peserta || 'mahasiswa';
    form.jenis_kelamin = user.jenis_kelamin || '';
    form.nomor_identitas = user.nomor_identitas || '';
    form.program_studi_id = user.program_studi_id || null;
    form.tahun_mulai = user.tahun_mulai || '';
    form._query = { tab: activeTab.value };
    showForm.value = true;
}

function closeForm() {
    showForm.value = false;
}

function submitForm() {
    form.put(route('admin.identity.users.update', editingUser.value.id), {
        preserveScroll: true,
        onSuccess: closeForm,
    });
}

function openRoleModal(user) {
    selectedRoles.value = user.roles || [];
    showRoles.value = true;
}

async function destroyUser(user) {
    if (!await confirm.confirm(`Hapus pengguna "${user.name}"?`)) return;

    router.delete(route('admin.identity.users.destroy', user.id), { preserveScroll: true });
}

const columns = [
    {
        accessorKey: 'name',
        header: 'Nama',
        cell: info => h('div', [
            h('p', { class: 'font-semibold text-text-heading' }, info.getValue()),
            info.row.original.username
                ? h('p', { class: 'text-label-md text-text-muted' }, `@${info.row.original.username}`)
                : null,
        ]),
    },
    {
        accessorKey: 'email',
        header: 'Email',
        cell: info => info.getValue() || '-',
    },
    {
        id: 'identitas',
        header: 'Identitas Peserta',
        enableSorting: false,
        cell: info => {
            const user = info.row.original;
            const jenis = user.jenis_peserta;
            const isPeserta = (user.role_names || []).includes('peserta');

            if (!isPeserta || !jenis) return '-';

            return h('div', { class: 'space-y-1' }, [
                h(
                    'p',
                    { class: 'font-medium text-text-heading' },
                    jenisPesertaLabel[jenis] || jenis,
                ),
                h('div', { class: 'flex flex-wrap items-center gap-1' }, [
                    h(
                        BaseBadge,
                        { variant: user.identitas_lengkap ? 'success' : 'warning' },
                        () => (user.identitas_lengkap ? 'Lengkap' : 'Belum lengkap'),
                    ),
                    user.identitas_terkunci
                        ? h(BaseBadge, { variant: 'neutral' }, () => 'Terkunci')
                        : null,
                ]),
            ]);
        },
    },
    {
        accessorKey: 'roles',
        header: 'Role',
        enableSorting: false,
        cell: info => {
            const roles = info.row.original.roles || [];
            const visible = roles.slice(0, 2);

            return h('div', { class: 'flex flex-wrap items-center gap-1' }, [
                ...visible.map(role => h(BaseBadge, { variant: 'secondary' }, () => role.name)),
                roles.length > 2
                    ? h(
                        BaseButton,
                        {
                            size: 'xs',
                            variant: 'ghost',
                            onClick: () => openRoleModal(info.row.original),
                        },
                        () => `+${roles.length - 2} lainnya`,
                    )
                    : null,
            ]);
        },
    },
    {
        accessorKey: 'status',
        header: 'Status',
        meta: { align: 'center' },
        cell: info => h(
            BaseBadge,
            { variant: info.getValue() ? 'success' : 'neutral' },
            () => (info.getValue() ? 'Aktif' : 'Nonaktif'),
        ),
    },
    {
        accessorKey: 'last_login',
        header: 'Terakhir Login',
        cell: info => info.getValue() || '-',
    },
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => h('div', { class: 'flex items-center justify-center gap-1' }, [
            h(
                BaseButton,
                {
                    variant: 'secondary',
                    iconOnly: true,
                    title: 'Detail',
                    'aria-label': 'Lihat detail pengguna',
                    onClick: () => openDetail(info.row.original),
                },
                () => h(IconEye, { size: 16 }),
            ),
            h(
                BaseButton,
                {
                    variant: 'secondary',
                    iconOnly: true,
                    title: 'Ubah',
                    'aria-label': 'Ubah',
                    onClick: () => openEdit(info.row.original),
                },
                () => h(IconEdit, { size: 16 }),
            ),
            h(
                BaseButton,
                {
                    variant: 'danger',
                    iconOnly: true,
                    title: 'Hapus',
                    'aria-label': 'Hapus',
                    onClick: () => destroyUser(info.row.original),
                },
                () => h(IconTrash, { size: 16 }),
            ),
        ]),
    },
];

const visibleColumns = computed(() =>
    activeTab.value === 'peserta'
        ? columns.filter((column) => column.accessorKey !== 'roles')
        : columns,
);
</script>

<template>
    <Head title="Manajemen Pengguna" />
    <TataLetakDasbor title="Manajemen Pengguna" subtitle="Kelola akun, role, dan status pengguna">
        <div>
            <AppTabs class="relative z-10 pl-3" :tabs="tabs" :model-value="activeTab" @update:model-value="switchTab" />

            <AppDataTable
                :key="activeTab"
                :table-key="`identity-user-table-${activeTab}`"
                :data="props.users.data"
                :columns="visibleColumns"
                title="Daftar Pengguna"
                searchable
                search-placeholder="Cari nama, username, atau email..."
                server-side
                :server-total-rows="props.users.total"
                :reload-only="['users', 'userCounts']"
                :filters="tableFilters"
                :page-size="10"
                :page-size-options="[10, 25, 50, 100]"
            >
                <template #actions>
                    <BaseButton size="sm" @click="openCreate">
                        <IconPlus :size="16" />
                        Tambah Pengguna
                    </BaseButton>
                </template>
            </AppDataTable>
        </div>

        <BaseModal :show="showForm" max-width="3xl" @close="closeForm">
            <BaseModalHeader>
                <div class="flex items-center justify-between gap-3 px-6 py-4">
                    <h2 class="text-title-lg font-semibold text-text-heading">Ubah Pengguna</h2>
                    <BaseButton variant="ghost" size="sm" @click="closeForm">Tutup</BaseButton>
                </div>
            </BaseModalHeader>

            <form class="space-y-4 p-6" @submit.prevent="submitForm">
                <div>
                    <BaseFieldLabel for="user-name" required>Nama</BaseFieldLabel>
                    <BaseInput id="user-name" v-model="form.name" :error="Boolean(form.errors.name)" />
                    <BaseInputError :message="form.errors.name" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <BaseFieldLabel for="user-username" required>Username</BaseFieldLabel>
                        <BaseInput id="user-username" v-model="form.username" :error="Boolean(form.errors.username)" />
                        <BaseInputError :message="form.errors.username" />
                    </div>
                    <div>
                        <BaseFieldLabel for="user-email" required>Email</BaseFieldLabel>
                        <BaseInput id="user-email" v-model="form.email" type="email" :error="Boolean(form.errors.email)" />
                        <BaseInputError :message="form.errors.email" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <BaseFieldLabel for="user-password">Password baru</BaseFieldLabel>
                        <BaseInput id="user-password" v-model="form.password" type="password" :error="Boolean(form.errors.password)" />
                        <BaseInputError :message="form.errors.password" />
                        <p class="mt-1 text-label-md text-text-muted">
                            Kosongkan jika tidak mengubah password. Minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.
                        </p>
                        <PasswordStrengthCheck :password="form.password" />
                    </div>
                    <div>
                        <BaseFieldLabel for="user-password-confirmation">Konfirmasi password</BaseFieldLabel>
                        <BaseInput id="user-password-confirmation" v-model="form.password_confirmation" type="password" />
                    </div>
                </div>
                <div>
                    <BaseFieldLabel required>Role</BaseFieldLabel>
                    <BaseCheckboxGroup v-model="form.role_ids" :options="roleOptions" inline />
                    <BaseInputError :message="form.errors.role_ids" />
                </div>
                <template v-if="isPesertaRole">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <BaseFieldLabel required>Jenis Peserta</BaseFieldLabel>
                            <DropDown
                                v-model="form.jenis_peserta"
                                :options="jenisPesertaOptions"
                                option-label="label"
                                option-value="value"
                                placeholder="Pilih jenis peserta"
                            />
                            <BaseInputError :message="form.errors.jenis_peserta" />
                        </div>
                        <div>
                            <BaseFieldLabel required>{{ labelIdentitas }}</BaseFieldLabel>
                            <BaseInput v-model="form.nomor_identitas" maxlength="30" />
                            <BaseInputError :message="form.errors.nomor_identitas" />
                        </div>
                    </div>
                    <div>
                        <BaseFieldLabel required>Jenis Kelamin</BaseFieldLabel>
                        <BaseRadio
                            v-model="form.jenis_kelamin"
                            name="user-jenis-kelamin"
                            :options="jenisKelaminOptions"
                            inline
                        />
                        <BaseInputError :message="form.errors.jenis_kelamin" />
                    </div>
                    <div v-if="memerlukanAkademik">
                        <BaseFieldLabel required>Program Studi</BaseFieldLabel>
                        <DropDown
                            v-model="form.program_studi_id"
                            :options="props.programStudis"
                            option-label="label"
                            option-value="value"
                            placeholder="Pilih program studi"
                            clearable
                        />
                        <BaseInputError :message="form.errors.program_studi_id" />
                    </div>
                    <div v-if="memerlukanTahun">
                        <BaseFieldLabel required>Tahun Angkatan</BaseFieldLabel>
                        <BaseInput v-model="form.tahun_mulai" type="number" />
                        <BaseInputError :message="form.errors.tahun_mulai" />
                    </div>
                </template>
                <BaseToggle v-model="form.status" label="Status aktif" />
            </form>

            <BaseModalFooter>
                <div class="flex justify-end gap-2 border-t border-outline-variant/40 px-6 py-4">
                    <BaseButton variant="secondary" size="sm" @click="closeForm">Batal</BaseButton>
                    <BaseButton size="sm" :disabled="form.processing" @click="submitForm">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </BaseModal>

        <DetailModalShell
            :show="showDetail"
            max-width="4xl"
            title="Detail Pengguna"
            :subtitle="detailUser
                ? `${detailUser.name}${detailUser.email ? ` · ${detailUser.email}` : ''}`
                : ''"
            @close="closeDetail"
        >
            <div v-if="detailUser">
                <DetailFieldRow v-for="(row, rowIndex) in detailRows" :key="rowIndex">
                    <DetailField
                        v-for="field in row"
                        :key="field.label"
                        :label="field.label"
                        :value="field.value"
                    >
                        <template v-if="field.type === 'roles'">
                            <div class="flex flex-wrap gap-1.5">
                                <BaseBadge
                                    v-for="role in detailUser.roles || []"
                                    :key="role.id"
                                    variant="secondary"
                                >
                                    {{ role.name }}
                                </BaseBadge>
                                <span v-if="!detailUser.roles?.length" class="text-sm text-text-muted">
                                    —
                                </span>
                            </div>
                        </template>
                        <template v-else-if="field.type === 'status-akun'">
                            <BaseBadge :variant="detailUser.status ? 'success' : 'neutral'">
                                {{ detailUser.status ? 'Aktif' : 'Nonaktif' }}
                            </BaseBadge>
                        </template>
                        <template v-else-if="field.type === 'status-identitas'">
                            <div class="flex flex-wrap gap-1.5">
                                <BaseBadge :variant="detailUser.identitas_lengkap ? 'success' : 'warning'">
                                    {{ detailUser.identitas_lengkap ? 'Identitas lengkap' : 'Identitas belum lengkap' }}
                                </BaseBadge>
                                <BaseBadge v-if="detailUser.identitas_terkunci" variant="neutral">
                                    Terkunci
                                </BaseBadge>
                            </div>
                        </template>
                        <template v-else>{{ field.value }}</template>
                    </DetailField>
                </DetailFieldRow>
            </div>
        </DetailModalShell>

        <BaseModal :show="showRoles" max-width="md" @close="showRoles = false">
            <BaseModalHeader>
                <div class="px-6 py-4 text-title-lg font-semibold text-text-heading">Daftar Role</div>
            </BaseModalHeader>
            <div class="flex flex-wrap gap-2 p-6">
                <BaseBadge v-for="role in selectedRoles" :key="role.id" variant="secondary">
                    {{ role.name }}
                </BaseBadge>
            </div>
        </BaseModal>
    </TataLetakDasbor>
</template>
