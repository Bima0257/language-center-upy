<script setup>
import { computed, nextTick, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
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
import { jenisKelaminOptions, labelJenisKelamin } from '@/constants/jenisKelamin';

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

const page = usePage();
const isEditing = ref(false);
const namaInput = ref(null);
const ktmInput = ref(null);
const batasGambarMb = computed(() => page.props.image?.uploadMaxMb ?? 5);

function labelFakultas(item) {
    return `${item.nama}${item.aktif === false ? ' — nonaktif' : ''}`;
}

function labelProgramStudi(item) {
    return `${item.nama}${item.aktif === false ? ' — nonaktif' : ''}`;
}

const ktmForm = useForm({
    ktm: null,
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    nomor_telepon: props.user.nomor_telepon || '',
    jenis_kelamin: props.peserta?.jenis_kelamin || '',
    nomor_identitas: props.peserta?.nomor_identitas || '',
    fakultas_id: props.peserta?.fakultas_id || '',
    program_studi_id: props.peserta?.program_studi_id || '',
    tahun_mulai: props.peserta?.tahun_mulai || '',
});

const emailBelumTerverifikasi = computed(
    () => props.mustVerifyEmail && !props.user.email_verified_at,
);
const dataIdentitasTerkunci = computed(() => props.identitasTerkunci || props.prodiTerkunci);

const jenisPeserta = computed(() => props.peserta?.jenis_peserta || 'mahasiswa');
const memerlukanAkademik = computed(() => ['mahasiswa', 'dosen'].includes(jenisPeserta.value));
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
        if (!form.jenis_kelamin) return false;
        if (!form.nomor_identitas) return false;
        if (memerlukanAkademik.value && (!form.fakultas_id || !form.program_studi_id)) return false;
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
        { label: 'Jenis Kelamin', value: peserta.label_jenis_kelamin || labelJenisKelamin(peserta.jenis_kelamin) },
        { label: peserta.label_identitas, value: peserta.nomor_identitas },
        { label: 'Program Studi', value: peserta.program_studi },
        { label: 'Fakultas', value: peserta.fakultas },
        { label: labelTahun, value: peserta.tahun_mulai },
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
        jenis_kelamin: props.peserta?.jenis_kelamin || '',
        nomor_identitas: props.peserta?.nomor_identitas || '',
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

function bukaPilihKtm() {
    if (ktmForm.processing) return;

    ktmInput.value?.click();
}

function pilihKtm(event) {
    const file = event.target.files?.[0];

    if (!file) return;

    ktmForm.ktm = file;
    ktmForm.post(route('profile.ktm.update'), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            ktmForm.reset();
            ktmForm.clearErrors();

            if (ktmInput.value) {
                ktmInput.value.value = '';
            }
        },
    });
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
    <component :is="embedded ? 'div' : BaseCard" v-bind="embedded ? {} : { padding: 'p-4 sm:p-6' }">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-title-lg font-semibold text-text-heading">Informasi Pribadi</h2>
                <p class="mt-1 break-words text-label-md text-text-muted">{{ subjudul }}</p>
            </div>

            <BaseButton
                v-if="!isEditing"
                variant="secondary"
                size="sm"
                class="min-h-11 w-full sm:min-h-0 sm:w-auto"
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
                    <BaseFieldLabel for="profil-nama" value="Nama Lengkap" required />
                    <BaseInput
                        id="profil-nama"
                        ref="namaInput"
                        v-model="form.name"
                        type="text"
                        maxlength="255"
                        required
                        autocomplete="name"
                    />
                    <BaseInputError :message="form.errors.name" class="mt-2" />
                </div>

                <div>
                    <BaseFieldLabel for="profil-email" value="Email" required />
                    <BaseInput
                        id="profil-email"
                        v-model="form.email"
                        type="email"
                        maxlength="255"
                        required
                        autocomplete="email"
                    />
                    <p class="mt-1 text-label-md text-text-muted">
                        Mengganti email akan membuat akun perlu verifikasi ulang.
                    </p>
                    <BaseInputError :message="form.errors.email" class="mt-2" />
                </div>

                <div>
                    <BaseFieldLabel for="profil-telepon" value="No. Telepon" />
                    <BaseInput
                        id="profil-telepon"
                        v-model="form.nomor_telepon"
                        type="tel"
                        maxlength="20"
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
                            <BaseBadge variant="pastel" wrap>{{ peserta.label_jenis_peserta }}</BaseBadge>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <BaseFieldLabel value="Jenis Kelamin" required />
                        <BaseRadio
                            v-model="form.jenis_kelamin"
                            name="profil-jenis-kelamin"
                            :options="jenisKelaminOptions"
                            inline
                            :disabled="dataIdentitasTerkunci"
                        />
                        <BaseInputError :message="form.errors.jenis_kelamin" class="mt-2" />
                    </div>

                    <div>
                        <BaseFieldLabel for="profil-nomor-identitas" :value="labelIdentitas" :required="!dataIdentitasTerkunci" />
                        <BaseInput
                            id="profil-nomor-identitas"
                            v-model="nomorIdentitas"
                            type="text"
                            :inputmode="memerlukanNomorAngka ? 'numeric' : 'text'"
                            :pattern="memerlukanNomorAngka ? '[0-9]*' : undefined"
                            maxlength="30"
                            required
                            :disabled="dataIdentitasTerkunci"
                        />
                        <BaseInputError :message="form.errors.nomor_identitas" class="mt-2" />
                        <p v-if="dataIdentitasTerkunci" class="mt-2 break-words rounded-xl bg-info-container px-4 py-3 text-label-md text-on-info-container">
                            Data identitas (nomor identitas, jenis kelamin, dan tahun angkatan) terkunci karena pendaftaran ujian sudah disetujui. Hubungi admin untuk perubahan.
                        </p>
                    </div>

                    <template v-if="memerlukanAkademik">
                        <div>
                            <DropDown
                                v-model="form.fakultas_id"
                                :options="fakultas"
                                label="Fakultas"
                                placeholder="Pilih fakultas"
                                :option-label="labelFakultas"
                                option-value="id"
                                :disabled="prodiTerkunci"
                                :required="!dataIdentitasTerkunci"
                            />
                            <BaseInputError :message="form.errors.fakultas_id" class="mt-2" />
                        </div>

                        <div>
                            <DropDown
                                v-model="form.program_studi_id"
                                :options="programStudi"
                                label="Program Studi"
                                placeholder="Pilih program studi"
                                :option-label="labelProgramStudi"
                                option-value="id"
                                :disabled="prodiTerkunci"
                                :required="!dataIdentitasTerkunci"
                            />
                            <BaseInputError :message="form.errors.program_studi_id" class="mt-2" />
                        </div>

                        <div v-if="memerlukanTahun">
                            <BaseFieldLabel for="profil-tahun-mulai" :value="labelTahun" :required="memerlukanTahun" />
                            <BaseInput
                                id="profil-tahun-mulai"
                                v-model="form.tahun_mulai"
                                type="number"
                                min="2000"
                                :max="tahunMaksimal"
                                :disabled="dataIdentitasTerkunci"
                                :required="memerlukanTahun"
                            />
                            <BaseInputError :message="form.errors.tahun_mulai" class="mt-2" />
                        </div>

                        <p
                            v-if="prodiTerkunci"
                            class="break-words rounded-xl bg-info-container px-4 py-3 text-label-md text-on-info-container sm:col-span-2"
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
                    <BaseBadge v-if="baris.badge" :variant="baris.badgeVariant" wrap>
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
            v-if="!isEditing && adalahPeserta && peserta && jenisPeserta === 'mahasiswa'"
            class="mt-5 border-t border-outline-variant/40 pt-5"
        >
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h3 class="text-label-md font-semibold text-text-heading">Kartu Tanda Mahasiswa (KTM)</h3>
                    <p class="mt-1 break-words text-label-md text-text-muted">
                        KTM wajib diunggah untuk peserta mahasiswa. Format JPG, PNG, atau WebP; maks.
                        {{ batasGambarMb }}MB dan otomatis dikompres.
                    </p>
                </div>
                <BaseBadge :variant="peserta.ktm_url ? 'success' : 'warning'" wrap>
                    {{ peserta.ktm_url ? 'Sudah diunggah' : 'Belum diunggah' }}
                </BaseBadge>
            </div>

            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                <a
                    v-if="peserta.ktm_url"
                    :href="peserta.ktm_url"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-outline-variant bg-surface-white px-3.5 py-2 text-center text-label-md font-semibold text-text-heading transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-1 sm:min-h-0 sm:w-auto"
                >
                    Lihat KTM
                </a>
                <BaseButton
                    variant="secondary"
                    size="sm"
                    type="button"
                    class="min-h-11 w-full sm:min-h-0 sm:w-auto"
                    :disabled="ktmForm.processing"
                    @click="bukaPilihKtm"
                >
                    {{ ktmForm.processing ? 'Mengunggah...' : (peserta.ktm_url ? 'Ganti KTM' : 'Unggah KTM') }}
                </BaseButton>
                <input
                    ref="ktmInput"
                    type="file"
                    class="hidden"
                    accept="image/jpeg,image/png,image/webp"
                    @change="pilihKtm"
                />
            </div>
            <BaseInputError :message="ktmForm.errors.ktm" class="mt-2" />
        </div>

        <div
            v-if="adalahPeserta && !peserta"
            class="mt-4 rounded-xl bg-warning-container/60 p-4 text-label-md text-on-warning-container"
        >
            <p class="break-words">Data identitas peserta belum lengkap. Lengkapi data terlebih dahulu agar dapat mendaftar ujian.</p>
            <Link
                :href="route('onboarding.verify-identity')"
                class="mt-2 inline-flex min-h-11 items-center font-semibold text-secondary hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40"
            >
                Lengkapi Identitas
            </Link>
        </div>
    </component>
</template>
