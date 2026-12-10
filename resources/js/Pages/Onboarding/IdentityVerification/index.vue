<script setup>
import { computed, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import OnboardingLayout from '@/Layouts/OnboardingLayout.vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import FileUpload from '@/Components/Shared/FileUpload.vue';
import {
    jenisPesertaOptions,
    labelIdentitasPeserta,
} from '@/constants/jenisPeserta';

const props = defineProps({
    profil: { type: Object, default: null },
    jenisPeserta: { type: String, default: 'mahasiswa' },
    opsiJenisPeserta: { type: Array, default: () => jenisPesertaOptions },
    bisaPilihJenis: { type: Boolean, default: true },
    prodiTerkunci: { type: Boolean, default: false },
    identitasTerkunci: { type: Boolean, default: false },
    fakultas: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
    fotoUrl: { type: String, default: null },
});

const form = useForm({
    jenis_peserta: props.profil?.jenis_peserta || props.jenisPeserta || 'mahasiswa',
    nomor_identitas: props.profil?.nomor_identitas || '',
    institusi: props.profil?.institusi || '',
    fakultas_id: props.profil?.fakultas_id || '',
    program_studi_id: props.profil?.program_studi_id || '',
    tahun_mulai: props.profil?.tahun_mulai || '',
    foto: null,
});

const jenis = computed(() => form.jenis_peserta || 'mahasiswa');
const memerlukanAkademik = computed(() => ['mahasiswa', 'dosen'].includes(jenis.value));
const memerlukanInstitusi = computed(() => jenis.value === 'umum');
const memerlukanTahun = computed(() => jenis.value === 'mahasiswa');
const memerlukanNomorAngka = computed(() => ['mahasiswa', 'dosen'].includes(jenis.value));
const labelIdentitas = computed(() => labelIdentitasPeserta(jenis.value));
const tahunMaksimal = new Date().getFullYear() + 1;
const programStudiTersaring = computed(() => {
    if (!form.fakultas_id) return [];

    return props.programStudi.filter((prodi) => prodi.fakultas_id === form.fakultas_id);
});
const nomorIdentitas = computed({
    get: () => form.nomor_identitas,
    set: (nilai) => {
        form.nomor_identitas = memerlukanNomorAngka.value
            ? String(nilai ?? '').replace(/\D/g, '')
            : nilai;
    },
});

watch(() => form.fakultas_id, (fakultasBaru, fakultasLama) => {
    if (fakultasBaru !== fakultasLama) {
        form.program_studi_id = '';
    }
});

watch(jenis, (jenisBaru) => {
    if (['mahasiswa', 'dosen'].includes(jenisBaru)) {
        form.nomor_identitas = String(form.nomor_identitas ?? '').replace(/\D/g, '');
    }

    if (jenisBaru === 'umum') {
        form.fakultas_id = '';
        form.program_studi_id = '';
        form.tahun_mulai = '';
    } else {
        form.institusi = '';

        if (jenisBaru === 'dosen') {
            form.tahun_mulai = '';
        }
    }
});

const bisaSimpan = computed(() => {
    if (!form.nomor_identitas) return false;
    if (memerlukanAkademik.value && (!form.fakultas_id || !form.program_studi_id)) return false;
    if (memerlukanInstitusi.value && !form.institusi) return false;
    if (memerlukanTahun.value && !form.tahun_mulai) return false;

    return true;
});

function submit() {
    if (form.processing || !bisaSimpan.value) return;

    form.post(route('onboarding.upload-identity'), {
        preserveScroll: true,
        forceFormData: true,
    });
}
</script>

<template>
    <Head title="Lengkapi Identitas" />
    <OnboardingLayout :current-step="2">
        <div class="mx-auto w-full max-w-[680px] px-4 pb-8 pt-8 sm:px-6 sm:pt-10">
            <header class="mb-6 text-center">
                <h1 class="text-[26px] font-bold leading-[1.3] text-text-heading sm:text-[28px]">
                    Lengkapi Identitas
                </h1>
                <p class="mt-1.5 text-[14px] leading-relaxed text-text-muted">
                    Isi data identitas sebelum mendaftar atau mengikuti ujian.
                </p>
            </header>

            <form @submit.prevent="submit">
                <div class="rounded-xl border border-outline-variant bg-surface-white p-4 sm:p-6">
                    <BaseFormGrid>
                        <div class="min-w-0 sm:col-span-2">
                            <FileUpload
                                v-model="form.foto"
                                label="Foto Profil / Foto Identitas"
                                accept="image/jpeg,image/png,image/webp"
                                variant="dropzone"
                                preview-in-dropzone
                                preview-height-class="max-h-44"
                                placeholder="Pilih foto wajah"
                                :hint="`Opsional. Gunakan foto wajah yang jelas. Foto ini tampil di profil dan digunakan untuk verifikasi identitas. Maks. ${$page.props.image?.uploadMaxMb ?? 5}MB, dimensi maks. ${$page.props.image?.maxDimension ?? 6000}×${$page.props.image?.maxDimension ?? 6000}px, otomatis dikompres.`"
                                :preview-url="fotoUrl"
                                :error="form.errors.foto"
                            />
                        </div>

                        <div v-if="bisaPilihJenis" class="min-w-0">
                            <DropDown
                                v-model="form.jenis_peserta"
                                :options="opsiJenisPeserta"
                                label="Jenis Peserta"
                                placeholder="Pilih jenis peserta"
                                option-label="label"
                                option-value="value"
                                size="form"
                                :required="bisaPilihJenis"
                                :invalid="Boolean(form.errors.jenis_peserta)"
                            />
                            <BaseInputError :message="form.errors.jenis_peserta" />
                        </div>

                        <div v-if="memerlukanInstitusi" class="min-w-0">
                            <BaseFieldLabel for="identitas-institusi" value="Institusi" required />
                            <BaseInput
                                id="identitas-institusi"
                                v-model="form.institusi"
                                size="sm"
                                type="text"
                                placeholder="Nama institusi/instansi"
                                required
                                :aria-invalid="Boolean(form.errors.institusi)"
                            />
                            <BaseInputError :message="form.errors.institusi" />
                        </div>

                        <div class="min-w-0">
                            <BaseFieldLabel
                                for="identitas-nomor"
                                :value="labelIdentitas"
                                :required="!identitasTerkunci"
                            />
                            <BaseInput
                                id="identitas-nomor"
                                v-model="nomorIdentitas"
                                size="sm"
                                type="text"
                                :inputmode="memerlukanNomorAngka ? 'numeric' : 'text'"
                                :pattern="memerlukanNomorAngka ? '[0-9]*' : undefined"
                                maxlength="30"
                                :placeholder="`Masukkan ${labelIdentitas}`"
                                :disabled="identitasTerkunci"
                                :required="!identitasTerkunci"
                                :aria-invalid="Boolean(form.errors.nomor_identitas)"
                            />
                            <BaseInputError :message="form.errors.nomor_identitas" />
                            <p
                                v-if="jenis === 'umum'"
                                class="mt-2 text-[13px] leading-relaxed text-text-muted"
                            >
                                Gunakan NIK (16 digit), paspor, KITAS, atau nomor identitas resmi lainnya.
                            </p>
                            <p
                                v-if="identitasTerkunci"
                                class="mt-2 rounded-lg border border-info/25 bg-info-container px-3 py-2 text-[13px] leading-relaxed text-on-info-container"
                            >
                                Nomor identitas terkunci karena pendaftaran ujian sudah disetujui. Hubungi admin untuk perubahan.
                            </p>
                        </div>

                        <template v-if="memerlukanAkademik">
                            <div class="min-w-0">
                                <DropDown
                                    v-model="form.fakultas_id"
                                    :options="fakultas"
                                    label="Fakultas"
                                    placeholder="Pilih fakultas"
                                    option-label="nama"
                                    option-value="id"
                                    size="form"
                                    wrap-options
                                    required
                                    :disabled="prodiTerkunci"
                                    :invalid="Boolean(form.errors.fakultas_id)"
                                />
                                <BaseInputError :message="form.errors.fakultas_id" />
                            </div>
                            <div class="min-w-0">
                                <DropDown
                                    v-model="form.program_studi_id"
                                    :options="programStudiTersaring"
                                    label="Program Studi"
                                    :placeholder="form.fakultas_id ? 'Pilih program studi' : 'Pilih fakultas terlebih dahulu'"
                                    option-label="nama"
                                    option-value="id"
                                    size="form"
                                    wrap-options
                                    required
                                    :disabled="prodiTerkunci || !form.fakultas_id"
                                    :invalid="Boolean(form.errors.program_studi_id)"
                                />
                                <BaseInputError :message="form.errors.program_studi_id" />
                            </div>
                            <p
                                v-if="prodiTerkunci"
                                class="rounded-lg border border-info/25 bg-info-container px-3 py-2 text-[13px] leading-relaxed text-on-info-container sm:col-span-2"
                            >
                                Program studi terkunci karena pendaftaran ujian sudah disetujui atau ujian sudah diikuti. Hubungi admin untuk perubahan.
                            </p>
                            <div v-if="memerlukanTahun" class="min-w-0">
                                <BaseFieldLabel for="identitas-tahun" value="Tahun Angkatan" required />
                                <BaseInput
                                    id="identitas-tahun"
                                    v-model="form.tahun_mulai"
                                    size="sm"
                                    type="number"
                                    min="2000"
                                    :max="tahunMaksimal"
                                    placeholder="Contoh: 2025"
                                    required
                                    :aria-invalid="Boolean(form.errors.tahun_mulai)"
                                />
                                <BaseInputError :message="form.errors.tahun_mulai" />
                            </div>
                        </template>
                    </BaseFormGrid>
                </div>

                <div class="mt-4 flex justify-end">
                    <BaseButton
                        type="submit"
                        size="lg"
                        shape="pill"
                        :disabled="form.processing || !bisaSimpan"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Identitas' }}
                    </BaseButton>
                </div>
            </form>
        </div>
    </OnboardingLayout>
</template>
