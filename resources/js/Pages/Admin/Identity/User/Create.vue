<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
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
import {
    jenisPesertaIdentitasLabel,
    jenisPesertaLabel,
    jenisPesertaOptions,
    labelIdentitasPeserta,
} from '@/constants/jenisPeserta';
import { jenisKelaminOptions, labelJenisKelamin } from '@/constants/jenisKelamin';
import { IconEdit, IconPlus, IconTrash } from '@tabler/icons-vue';

const props = defineProps({
    roles: { type: Array, default: () => [] },
    programStudis: { type: Array, default: () => [] },
});

const rows = ref([]);
const showModal = ref(false);
const editingIndex = ref(null);
const localError = ref('');
const bulkForm = useForm({ users: [] });

const roleOptions = computed(() => props.roles.map(role => ({ value: role.id, label: role.name })));
const roleNames = computed(() => Object.fromEntries(props.roles.map(role => [role.id, role.name])));
const isPesertaRow = computed(() => rowForm.value.role_ids.some(id => roleNames.value[id] === 'peserta'));
const rowJenisPeserta = computed(() => rowForm.value.jenis_peserta || 'mahasiswa');
const rowMemerlukanAkademik = computed(() => isPesertaRow.value && ['mahasiswa', 'dosen'].includes(rowJenisPeserta.value));
const rowMemerlukanTahun = computed(() => isPesertaRow.value && rowJenisPeserta.value === 'mahasiswa');
const rowLabelIdentitas = computed(() => labelIdentitasPeserta(rowJenisPeserta.value));

const labelField = {
    name: 'Nama',
    username: 'Username',
    email: 'Email',
    password: 'Password',
    status: 'Status',
    role_ids: 'Role',
    jenis_peserta: 'Jenis Peserta',
    jenis_kelamin: 'Jenis Kelamin',
    nomor_identitas: 'Nomor Identitas',
    program_studi_id: 'Program Studi',
    tahun_mulai: 'Tahun Angkatan',
};

const daftarErrorValidasi = computed(() => {
    const errors = bulkForm.errors || {};
    const daftar = [];

    if (errors.users) daftar.push(errors.users);

    for (const [key, message] of Object.entries(errors)) {
        const match = key.match(/^users\.(\d+)(?:\.(.+))?$/);

        if (!match) continue;

        const rowNumber = Number(match[1]) + 1;
        const field = match[2] ? match[2].split('.')[0] : null;
        const label = field ? (labelField[field] ?? field) : 'Data';

        daftar.push(`Baris ${rowNumber} (${label}): ${message}`);
    }

    return daftar;
});

function currentFieldError(field) {
    if (editingIndex.value === null) return null;

    const prefix = `users.${editingIndex.value}.${field}`;
    const key = Object.keys(bulkForm.errors || {})
        .find((errorKey) => errorKey === prefix || errorKey.startsWith(`${prefix}.`));

    return key ? bulkForm.errors[key] : null;
}

const rowForm = ref(emptyRow());

watch(() => rowForm.value.jenis_peserta, (jenisBaru) => {
    if (jenisBaru === 'dosen') {
        rowForm.value.tahun_mulai = '';
    }
});

function emptyRow() {
    return {
        name: '',
        username: '',
        email: '',
        password: '',
        status: true,
        role_ids: [],
        jenis_peserta: 'mahasiswa',
        jenis_kelamin: '',
        nomor_identitas: '',
        program_studi_id: null,
        tahun_mulai: '',
    };
}

function openCreate() {
    localError.value = '';
    editingIndex.value = null;
    rowForm.value = emptyRow();
    showModal.value = true;
}

function openEdit(index) {
    localError.value = '';
    editingIndex.value = index;
    rowForm.value = { ...rows.value[index], role_ids: [...rows.value[index].role_ids] };
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    localError.value = '';
}

function commitRow() {
    localError.value = '';

    if (!rowForm.value.name || !rowForm.value.username || !rowForm.value.email) {
        localError.value = 'Nama, username, dan email wajib diisi.';
        return;
    }

    if (rowForm.value.username.includes(' ')) {
        localError.value = 'Username tidak boleh mengandung spasi.';
        return;
    }

    const passwordValid = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/.test(rowForm.value.password || '');

    if (!passwordValid) {
        localError.value = 'Password minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, angka, dan simbol.';
        return;
    }

    if (!rowForm.value.role_ids.length) {
        localError.value = 'Minimal satu role harus dipilih.';
        return;
    }

    const duplicate = rows.value.some((row, index) =>
        index !== editingIndex.value
        && (
            row.username === rowForm.value.username
            || String(row.email).trim().toLowerCase() === String(rowForm.value.email).trim().toLowerCase()
        ),
    );

    if (duplicate) {
        localError.value = 'Username atau email sudah ada di daftar.';
        return;
    }

    const jenisPeserta = rowForm.value.jenis_peserta || 'mahasiswa';
    const isPeserta = rowForm.value.role_ids.some(id => roleNames.value[id] === 'peserta');

    if (isPeserta && !rowForm.value.jenis_kelamin) {
        localError.value = 'Jenis kelamin wajib dipilih untuk peserta.';
        return;
    }

    if (isPeserta && !rowForm.value.nomor_identitas) {
        localError.value = 'Nomor identitas wajib diisi untuk peserta.';
        return;
    }

    if (isPeserta && ['mahasiswa', 'dosen'].includes(jenisPeserta) && !rowForm.value.program_studi_id) {
        localError.value = 'Program studi wajib dipilih untuk peserta mahasiswa atau dosen.';
        return;
    }

    if (isPeserta && jenisPeserta === 'mahasiswa' && !rowForm.value.tahun_mulai) {
        localError.value = 'Tahun angkatan wajib diisi untuk peserta mahasiswa.';
        return;
    }

    if (editingIndex.value !== null) {
        rows.value.splice(editingIndex.value, 1, { ...rowForm.value });
    } else {
        rows.value.push({ ...rowForm.value });
    }

    closeModal();
}

function removeRow(index) {
    rows.value.splice(index, 1);
}

function submit() {
    if (!rows.value.length) {
        localError.value = 'Tambahkan minimal satu pengguna.';
        return;
    }

    bulkForm.users = rows.value;
    bulkForm.post(route('admin.identity.users.bulk.store'), {
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <Head title="Tambah Pengguna Massal" />
    <TataLetakDasbor
        title="Tambah Pengguna Massal"
        subtitle="Tambahkan hingga 10 pengguna sekaligus"
        :back-href="route('admin.identity.users.index', { tab: 'admin' })"
    >
        <BaseCard :padding="false">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant/40 px-5 py-4">
                <div>
                    <h2 class="text-title-lg font-semibold text-text-heading">Daftar Pengguna ({{ rows.length }}/10)</h2>
                    <p class="text-body-md text-text-muted">Data disimpan setelah tombol simpan ditekan.</p>
                </div>
                <BaseButton size="sm" :disabled="rows.length >= 10" @click="openCreate">
                    <IconPlus :size="16" />
                    Tambah Baris
                </BaseButton>
            </div>

            <div v-if="rows.length === 0" class="px-6 py-16 text-center text-body-md text-text-muted">
                Belum ada pengguna. Tambahkan baris terlebih dahulu.
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left">
                    <thead class="bg-surface-container-low text-label-md font-semibold uppercase tracking-wider text-text-muted">
                        <tr>
                            <th class="px-4 py-3">No.</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Username</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/30">
                        <tr v-for="(row, index) in rows" :key="`${row.username}-${index}`">
                            <td class="px-4 py-3 text-body-md text-text-body">{{ index + 1 }}</td>
                            <td class="px-4 py-3">
                                <p class="text-body-md font-medium text-text-heading">{{ row.name }}</p>
                                <p v-if="row.role_ids.some(id => roleNames[id] === 'peserta')" class="text-label-md text-text-muted">
                                    {{ jenisPesertaLabel[row.jenis_peserta] }}
                                    · {{ labelJenisKelamin(row.jenis_kelamin) }}
                                    · {{ jenisPesertaIdentitasLabel[row.jenis_peserta] }}: {{ row.nomor_identitas || '-' }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-body-md text-text-body">{{ row.username }}</td>
                            <td class="px-4 py-3 text-body-md text-text-body">{{ row.email }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <BaseBadge v-for="roleId in row.role_ids" :key="roleId" variant="secondary">
                                        {{ roleNames[roleId] || roleId }}
                                    </BaseBadge>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <BaseBadge :variant="row.status ? 'success' : 'neutral'">
                                    {{ row.status ? 'Aktif' : 'Nonaktif' }}
                                </BaseBadge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-1">
                                    <BaseButton variant="secondary" icon-only title="Ubah" aria-label="Ubah" @click="openEdit(index)">
                                        <IconEdit :size="16" />
                                    </BaseButton>
                                    <BaseButton variant="danger" icon-only title="Hapus" aria-label="Hapus" @click="removeRow(index)">
                                        <IconTrash :size="16" />
                                    </BaseButton>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-outline-variant/40 px-5 py-4">
                <p class="text-body-md text-text-muted">Maksimal 10 pengguna per pengiriman.</p>
                <div class="flex gap-2">
                    <BaseButton variant="secondary" size="sm" :href="route('admin.identity.users.index', { tab: 'admin' })">
                        Batal
                    </BaseButton>
                    <BaseButton size="sm" :disabled="bulkForm.processing || rows.length === 0" @click="submit">
                        {{ bulkForm.processing ? 'Menyimpan...' : `Simpan ${rows.length} Data` }}
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <div v-if="localError && !showModal" class="mt-3 rounded-xl bg-error-container px-4 py-3 text-body-md text-on-error-container">
            {{ localError }}
        </div>
        <div v-if="daftarErrorValidasi.length" class="mt-3 rounded-xl bg-error-container px-4 py-3 text-body-md text-on-error-container">
            <p class="font-semibold">Periksa kembali data berikut:</p>
            <ul class="mt-1 list-disc space-y-1 pl-5">
                <li v-for="message in daftarErrorValidasi" :key="message">
                    {{ message }}
                </li>
            </ul>
        </div>

        <BaseModal :show="showModal" max-width="3xl" @close="closeModal">
            <BaseModalHeader>
                <div class="px-6 py-4 text-title-lg font-semibold text-text-heading">
                    {{ editingIndex === null ? "Tambah Pengguna" : "Ubah Pengguna" }}
                </div>
            </BaseModalHeader>
            <div class="space-y-4 p-6">
                <div v-if="localError" class="rounded-xl bg-error-container px-4 py-3 text-body-md text-on-error-container">
                    {{ localError }}
                </div>
                <div>
                    <BaseFieldLabel required>Nama</BaseFieldLabel>
                    <BaseInput v-model="rowForm.name" :error="Boolean(currentFieldError('name'))" />
                    <BaseInputError :message="currentFieldError('name')" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <BaseFieldLabel required>Username</BaseFieldLabel>
                        <BaseInput v-model="rowForm.username" :error="Boolean(currentFieldError('username'))" />
                        <BaseInputError :message="currentFieldError('username')" />
                    </div>
                    <div>
                        <BaseFieldLabel required>Email</BaseFieldLabel>
                        <BaseInput v-model="rowForm.email" type="email" :error="Boolean(currentFieldError('email'))" />
                        <BaseInputError :message="currentFieldError('email')" />
                    </div>
                </div>
                <div>
                    <BaseFieldLabel required>Password</BaseFieldLabel>
                    <BaseInput v-model="rowForm.password" type="password" :error="Boolean(currentFieldError('password'))" />
                    <BaseInputError :message="currentFieldError('password')" />
                    <p class="mt-1 text-label-md text-text-muted">
                        Minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.
                    </p>
                    <PasswordStrengthCheck :password="rowForm.password" />
                </div>
                <div>
                    <BaseFieldLabel required>Role</BaseFieldLabel>
                    <BaseCheckboxGroup v-model="rowForm.role_ids" :options="roleOptions" inline />
                    <BaseInputError :message="currentFieldError('role_ids')" />
                </div>
                <template v-if="isPesertaRow">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <BaseFieldLabel required>Jenis Peserta</BaseFieldLabel>
                            <DropDown
                                v-model="rowForm.jenis_peserta"
                                :options="jenisPesertaOptions"
                                option-label="label"
                                option-value="value"
                                placeholder="Pilih jenis peserta"
                            />
                            <BaseInputError :message="currentFieldError('jenis_peserta')" />
                        </div>
                        <div>
                            <BaseFieldLabel required>{{ rowLabelIdentitas }}</BaseFieldLabel>
                            <BaseInput v-model="rowForm.nomor_identitas" maxlength="30" :error="Boolean(currentFieldError('nomor_identitas'))" />
                            <BaseInputError :message="currentFieldError('nomor_identitas')" />
                        </div>
                    </div>
                    <div>
                        <BaseFieldLabel required>Jenis Kelamin</BaseFieldLabel>
                        <BaseRadio
                            v-model="rowForm.jenis_kelamin"
                            name="jenis-kelamin-bulk"
                            :options="jenisKelaminOptions"
                            inline
                        />
                        <BaseInputError :message="currentFieldError('jenis_kelamin')" />
                    </div>
                    <div v-if="rowMemerlukanAkademik">
                        <BaseFieldLabel required>Program Studi</BaseFieldLabel>
                        <DropDown
                            v-model="rowForm.program_studi_id"
                            :options="props.programStudis"
                            option-label="label"
                            option-value="value"
                            placeholder="Pilih program studi"
                            clearable
                        />
                        <BaseInputError :message="currentFieldError('program_studi_id')" />
                    </div>
                    <div v-if="rowMemerlukanTahun">
                        <BaseFieldLabel required>Tahun Angkatan</BaseFieldLabel>
                        <BaseInput v-model="rowForm.tahun_mulai" type="number" :error="Boolean(currentFieldError('tahun_mulai'))" />
                        <BaseInputError :message="currentFieldError('tahun_mulai')" />
                    </div>
                </template>
                <BaseToggle v-model="rowForm.status" label="Status aktif" />
            </div>
            <BaseModalFooter>
                <div class="flex justify-end gap-2 border-t border-outline-variant/40 px-6 py-4">
                    <BaseButton variant="secondary" size="sm" @click="closeModal">Batal</BaseButton>
                    <BaseButton size="sm" @click="commitRow">Tambahkan</BaseButton>
                </div>
            </BaseModalFooter>
        </BaseModal>
    </TataLetakDasbor>
</template>
