<script setup>
import { computed, nextTick, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { IconCircleCheck, IconPencil } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseFieldLabel from '@/Components/Base/BaseFieldLabel.vue';
import BaseFormActions from '@/Components/Base/BaseFormActions.vue';
import BaseFormGrid from '@/Components/Base/BaseFormGrid.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';
import BaseInputError from '@/Components/Base/BaseInputError.vue';
import DropDown from '@/Components/Shared/DropDown.vue';

const props = defineProps({
    user: { type: Object, required: true },
    peserta: { type: Object, default: null },
    fakultas: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
    prodiTerkunci: { type: Boolean, default: false },
    identitasTerkunci: { type: Boolean, default: false },
    adalahPeserta: { type: Boolean, default: false },
    mustVerifyEmail: { type: Boolean, default: false },
    embedded: { type: Boolean, default: false },
});

const isEditing = ref(false);
const namaInput = ref(null);

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    nomor_telepon: props.user.nomor_telepon || '',
    nomor_identitas: props.peserta?.nomor_identitas || '',
    institusi: props.peserta?.institusi || '',
    fakultas_id: props.peserta?.fakultas_id || '',
    program_studi_id: props.peserta?.program_studi_id || '',
    tahun_mulai: props.peserta?.tahun_mulai || '',
});

const emailBelumTerverifikasi = computed(
    () => props.mustVerifyEmail && !props.user.email_verified_at,
);

const jenisPeserta = computed(() => props.peserta?.jenis_peserta || 'mahasiswa');
const memerlukanAkademik = computed(() => ['mahasiswa', 'dosen'].includes(jenisPeserta.value));
const memerlukanInstitusi = computed(() => jenisPeserta.value === 'umum');
const memerlukanTahun = computed(() => jenisPeserta.value === 'mahasiswa');
const labelIdentitas = computed(() => props.peserta?.label_identitas || 'Nomor Identitas');
const labelTahun = computed(() => (memerlukanTahun.value ? 'Tahun Angkatan' : 'Tahun Mulai'));
const memerlukanNomorAngka = computed(() => ['mahasiswa', 'dosen'].includes(jenisPeserta.value));
const tahunMaksimal = new Date().getFullYear() + 1;
const nomorIdentitas = computed({
    get: () => form.nomor_identitas,
    set: (nilai) => {
        form.nomor_identitas = memerlukanNomorAngka.value
            ? String(nilai ?? '').replace(/\D/g, '')
            : nilai;
    },
});

const bisaSimpan = computed(() => {
    if (!form.name || !form.email) return false;

    if (props.adalahPeserta && props.peserta) {
        if (!form.nomor_identitas) return false;
        if (memerlukanAkademik.value && (!form.fakultas_id || !form.program_studi_id)) return false;
        if (memerlukanInstitusi.value && !form.institusi) return false;
        if (memerlukanTahun.value && !form.tahun_mulai) return false;
    }

    return true;
});

const barisKontak = computed(() => {
    const rows = [
        { label: 'Nama Lengkap', value: props.user.name },
        {
            label: 'Email',
            value: props.user.email,
            badge: emailBelumTerverifikasi.value ? 'Belum diverifikasi' : null,
            badgeVariant: 'warning',
        },
    ];

    if (props.user.nomor_telepon) {
        rows.push({ label: 'No. Telepon', value: props.user.nomor_telepon });
    }

    return rows;
});

const barisIdentitas = computed(() => {
    if (!props.peserta) {
        return [];
    }

    const peserta = props.peserta;
    const labelTahun = peserta.jenis_peserta === 'mahasiswa'
        ? 'Tahun Angkatan'
        : 'Tahun Mulai';

    return [
        { label: 'Jenis Peserta', value: peserta.label_jenis_peserta },
        { label: peserta.label_identitas, value: peserta.nomor_identitas },
        { label: 'Program Studi', value: peserta.program_studi },
        { label: 'Fakultas', value: peserta.fakultas },
        { label: labelTahun, value: peserta.tahun_mulai },
        { label: 'Institusi', value: peserta.institusi },
    ].filter((row) => row.value !== null && row.value !== undefined && String(row.value).trim() !== '');
});

const subjudul = computed(() => (
    props.adalahPeserta
        ? 'Data identitas dan kontak peserta.'
        : 'Data identitas dan kontak akun.'
));

function mulaiEdit() {
    form.clearErrors();
    form.defaults({
        name: props.user.name,
        email: props.user.email,
        nomor_telepon: props.user.nomor_telepon || '',
        nomor_identitas: props.peserta?.nomor_identitas || '',
        institusi: props.peserta?.institusi || '',
        fakultas_id: props.peserta?.fakultas_id || '',
        program_studi_id: props.peserta?.program_studi_id || '',
        tahun_mulai: props.peserta?.tahun_mulai || '',
    });
    form.reset();

    isEditing.value = true;

    nextTick(() => namaInput.value?.focus());
}

function batalEdit() {
    isEditing.value = false;

    form.reset();
    form.clearErrors();
}

function simpan() {
    form.patch(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
        },
    });
}
</script>

<template>
    <component :is="embedded ? 'div' : BaseCard">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-title-lg font-semibold text-text-heading">Informasi Pribadi</h2>
                <p class="mt-1 text-label-md text-text-muted">{{ subjudul }}</p>
            </div>

            <BaseButton
                v-if="!isEditing"
                variant="secondary"
                size="sm"
                @click="mulaiEdit"
            >
                <IconPencil :size="16" />
                Ubah Data
            </BaseButton>
        </div>

        <p
            v-if="form.recentlySuccessful"
            class="mt-3 inline-flex items-center gap-1.5 text-label-md font-medium text-success"
            role="status"
        >
            <IconCircleCheck :size="16" />
            Data berhasil disimpan.
        </p>

        <form v-if="isEditing" class="mt-4" @submit.prevent="simpan">
            <BaseFormGrid>
                <div>
                    <BaseFieldLabel for="profil-nama" value="Nama Lengkap" />
                    <BaseInput
                        id="profil-nama"
                        ref="namaInput"
                        v-model="form.name"
                        type="text"
                        required
                        autocomplete="name"
                    />
                    <BaseInputError :message="form.errors.name" class="mt-2" />
                </div>

                <div>
                    <BaseFieldLabel for="profil-email" value="Email" />
                    <BaseInput
                        id="profil-email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="email"
                    />
                    <BaseInputError :message="form.errors.email" class="mt-2" />
                </div>

                <div>
                    <BaseFieldLabel for="profil-telepon" value="No. Telepon" />
                    <BaseInput
                        id="profil-telepon"
                        v-model="form.nomor_telepon"
                        type="tel"
                        autocomplete="tel"
                        placeholder="08xxxxxxxxxx"
                    />
                    <BaseInputError :message="form.errors.nomor_telepon" class="mt-2" />
                </div>

                <template v-if="adalahPeserta && peserta">
                    <div class="border-t border-outline-variant/40 pt-5 sm:col-span-2">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-title-lg font-semibold text-text-heading">Identitas Peserta</h3>
                                <p class="mt-1 text-label-md text-text-muted">
                                    Perbarui data identitas Anda. Jenis peserta tidak dapat diubah.
                                </p>
                            </div>
                            <BaseBadge variant="pastel">{{ peserta.label_jenis_peserta }}</BaseBadge>
                        </div>
                    </div>

                    <div>
                        <BaseFieldLabel for="profil-nomor-identitas" :value="labelIdentitas" />
                        <BaseInput
                            id="profil-nomor-identitas"
                            v-model="nomorIdentitas"
                            type="text"
                            :inputmode="memerlukanNomorAngka ? 'numeric' : 'text'"
                            :pattern="memerlukanNomorAngka ? '[0-9]*' : undefined"
                            maxlength="30"
                            required
                            :disabled="identitasTerkunci"
                        />
                        <BaseInputError :message="form.errors.nomor_identitas" class="mt-2" />
                        <p v-if="identitasTerkunci" class="mt-2 rounded-xl bg-info-container px-4 py-3 text-label-md text-on-info-container">
                            Nomor identitas terkunci karena pendaftaran ujian sudah disetujui. Hubungi admin untuk perubahan.
                        </p>
                    </div>

                    <div v-if="memerlukanInstitusi">
                        <BaseFieldLabel for="profil-institusi" value="Institusi" />
                        <BaseInput
                            id="profil-institusi"
                            v-model="form.institusi"
                            type="text"
                            required
                        />
                        <BaseInputError :message="form.errors.institusi" class="mt-2" />
                    </div>

                    <template v-if="memerlukanAkademik">
                        <div>
                            <DropDown
                                v-model="form.fakultas_id"
                                :options="fakultas"
                                label="Fakultas"
                                placeholder="Pilih fakultas"
                                option-label="nama"
                                option-value="id"
                                :disabled="prodiTerkunci"
                            />
                            <BaseInputError :message="form.errors.fakultas_id" class="mt-2" />
                        </div>

                        <div>
                            <DropDown
                                v-model="form.program_studi_id"
                                :options="programStudi"
                                label="Program Studi"
                                placeholder="Pilih program studi"
                                option-label="nama"
                                option-value="id"
                                :disabled="prodiTerkunci"
                            />
                            <BaseInputError :message="form.errors.program_studi_id" class="mt-2" />
                        </div>

                        <div v-if="memerlukanTahun">
                            <BaseFieldLabel for="profil-tahun-mulai" :value="labelTahun" />
                            <BaseInput
                                id="profil-tahun-mulai"
                                v-model="form.tahun_mulai"
                                type="number"
                                min="2000"
                                :max="tahunMaksimal"
                                :required="memerlukanTahun"
                            />
                            <BaseInputError :message="form.errors.tahun_mulai" class="mt-2" />
                        </div>

                        <p
                            v-if="prodiTerkunci"
                            class="rounded-xl bg-info-container px-4 py-3 text-label-md text-on-info-container sm:col-span-2"
                        >
                            Program studi terkunci karena pendaftaran ujian sudah disetujui atau ujian sudah diikuti. Hubungi admin untuk perubahan.
                        </p>
                    </template>
                </template>
            </BaseFormGrid>

            <BaseFormActions
                class="mt-4"
                :processing="form.processing"
                :disabled="!bisaSimpan"
                @cancel="batalEdit"
            />
        </form>

        <dl v-else class="mt-4 divide-y divide-outline-variant/40">
            <div
                v-for="baris in barisKontak"
                :key="baris.label"
                class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[minmax(0,14rem)_1fr] sm:gap-4"
            >
                <dt class="text-label-md text-text-muted">{{ baris.label }}</dt>
                <dd class="flex min-w-0 flex-wrap items-center gap-2 text-body-md text-text-heading">
                    <span class="min-w-0 break-words">{{ baris.value }}</span>
                    <BaseBadge v-if="baris.badge" :variant="baris.badgeVariant">
                        {{ baris.badge }}
                    </BaseBadge>
                </dd>
            </div>
        </dl>

        <div v-if="!isEditing && barisIdentitas.length" class="mt-5 border-t border-outline-variant/40 pt-5">
            <h3 class="text-label-md font-semibold text-text-heading">Identitas Peserta</h3>
            <p class="mt-1 text-label-md text-text-muted">
                Data identitas dapat diperbarui melalui tombol Ubah Data.
            </p>

            <dl class="mt-3 divide-y divide-outline-variant/40">
                <div
                    v-for="baris in barisIdentitas"
                    :key="baris.label"
                    class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[minmax(0,14rem)_1fr] sm:gap-4"
                >
                    <dt class="text-label-md text-text-muted">{{ baris.label }}</dt>
                    <dd class="min-w-0 break-words text-body-md text-text-heading">{{ baris.value }}</dd>
                </div>
            </dl>
        </div>

        <div
            v-if="adalahPeserta && !peserta"
            class="mt-4 rounded-xl bg-warning-container/60 p-4 text-label-md text-on-warning-container"
        >
            <p>Data identitas peserta belum lengkap. Lengkapi data terlebih dahulu agar dapat mendaftar ujian.</p>
            <Link
                :href="route('onboarding.verify-identity')"
                class="mt-2 inline-flex font-semibold text-secondary hover:underline"
            >
                Lengkapi Identitas
            </Link>
        </div>
    </component>
</template>
