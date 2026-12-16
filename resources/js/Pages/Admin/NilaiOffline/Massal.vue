<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';

const props = defineProps({
    programTesTerpilih: { type: Object, default: null },
    sections: { type: Array, default: () => [] },
    peserta: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ujian: { type: Array, default: () => [] },
    totalMaksimum: { type: Number, default: 0 },
    totalTersedia: { type: Number, default: 0 },
    terpotong: { type: Boolean, default: false },
});

const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const canSave = computed(() => userPermissions.value.includes('admin.nilai-offline.simpan-massal'));

const form = useForm({
    program_tes_id: props.programTesTerpilih?.id ?? '',
    nilai: {},
});

const nilaiInput = ref({});

function inisialisasiNilai() {
    nilaiInput.value = Object.fromEntries(
        props.peserta.map((baris) => [
            baris.id,
            Object.fromEntries(
                (baris.sections ?? []).map((section) => [
                    section.section_id,
                    section.nilai !== null && section.nilai !== undefined ? String(section.nilai) : '',
                ]),
            ),
        ]),
    );
}

watch(() => props.peserta, inisialisasiNilai, { immediate: true });

function statusBaris(baris) {
    const input = nilaiInput.value[baris.id] ?? {};
    const sections = baris.sections ?? [];

    if (sections.length === 0) {
        return { status: 'kosong', valid: true, total: null };
    }

    const nilaiTerisi = sections.filter(
        (section) => String(input[section.section_id] ?? '').trim() !== '',
    );

    if (nilaiTerisi.length === 0) {
        return { status: 'kosong', valid: true, total: null };
    }

    if (nilaiTerisi.length < sections.length) {
        return { status: 'sebagian', valid: false, total: null };
    }

    let total = 0;

    for (const section of sections) {
        const mentah = String(input[section.section_id] ?? '').trim();
        const angka = Number(mentah);

        if (
            mentah === ''
            || Number.isNaN(angka)
            || angka < Number(section.minimum)
            || angka > Number(section.maksimum)
        ) {
            return { status: 'tidak_valid', valid: false, total: null };
        }

        total += angka;
    }

    return { status: 'valid', valid: true, total: Number(total.toFixed(1)) };
}

const statusPerBaris = computed(() => Object.fromEntries(
    props.peserta.map((baris) => [baris.id, statusBaris(baris)]),
));

const barisAkanDisimpan = computed(() => props.peserta.filter(
    (baris) => statusPerBaris.value[baris.id]?.status === 'valid',
));

const adaBarisTidakValid = computed(() => Object.values(statusPerBaris.value).some(
    (status) => !status.valid,
));

const bisaSimpan = computed(() => (
    canSave.value
    && !form.processing
    && barisAkanDisimpan.value.length > 0
    && !adaBarisTidakValid.value
));

const pesanError = computed(() => {
    const pesan = form.errors.nilai;

    if (Array.isArray(pesan)) return pesan.join(' ');

    return pesan || '';
});

function errorSection(baris, section) {
    return form.errors[`nilai.${baris.id}.${section.section_id}`]
        || form.errors[`nilai.${baris.id}`]
        || null;
}

function statusInput(baris) {
    const status = statusPerBaris.value[baris.id] ?? { status: 'kosong' };

    return {
        label: {
            kosong: 'Dilewati',
            sebagian: 'Belum lengkap',
            tidak_valid: 'Tidak valid',
            valid: 'Siap disimpan',
        }[status.status] || 'Dilewati',
        variant: {
            kosong: 'neutral',
            sebagian: 'warning',
            tidak_valid: 'danger',
            valid: 'success',
        }[status.status] || 'neutral',
    };
}

function formatDate(value) {
    if (!value) return '-';

    return new Date(`${String(value).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatTimeRange(jadwal) {
    const mulai = jadwal?.waktu_mulai?.substring(0, 5) || '-';
    const selesai = jadwal?.waktu_selesai?.substring(0, 5) || '-';

    return `${mulai} - ${selesai} WIB`;
}

function submit() {
    if (!bisaSimpan.value) return;

    form.clearErrors();
    form.program_tes_id = props.programTesTerpilih?.id ?? '';
    form.nilai = Object.fromEntries(
        barisAkanDisimpan.value.map((baris) => [
            baris.id,
            Object.fromEntries(
                (baris.sections ?? []).map((section) => [
                    section.section_id,
                    Number(nilaiInput.value[baris.id][section.section_id]),
                ]),
            ),
        ]),
    );

    form.post(route('admin.nilai-offline.simpan-massal'), {
        preserveScroll: true,
    });
}

function kembali() {
    router.visit(route('admin.nilai-offline.daftar', {
        program_tes_id: props.programTesTerpilih?.id,
    }));
}
</script>

<template>
    <Head :title="`Input Nilai Massal - ${props.programTesTerpilih?.nama || 'Nilai Offline'}`" />
    <TataLetakDasbor
        :title="`Input Nilai Massal - ${props.programTesTerpilih?.nama || 'Nilai Offline'}`"
        subtitle="Isi nilai beberapa peserta ujian offline sekaligus."
        :back-href="route('admin.nilai-offline.daftar', { program_tes_id: props.programTesTerpilih?.id })"
    >
        <BaseCard>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-title-lg font-semibold text-text-heading">Input Nilai Massal</h2>
                        <BaseBadge variant="pastel-blue">
                            {{ props.programTesTerpilih?.nama || '-' }}
                        </BaseBadge>
                    </div>
                    <p class="mt-1 max-w-3xl text-label-md text-text-muted">
                        Peserta approved ujian offline resmi yang belum memiliki sertifikat aktif.
                        Kosongkan semua input untuk melewati peserta. Nilai lama otomatis terisi.
                    </p>
                </div>

                <div class="text-right text-label-md text-text-muted">
                    <p>{{ props.peserta.length }} peserta siap dinilai</p>
                    <p v-if="props.totalMaksimum > 0">Total maksimum {{ props.totalMaksimum }}</p>
                </div>
            </div>

            <div
                v-if="props.terpotong"
                class="mt-4 rounded-xl border border-warning/40 bg-warning-container/40 px-4 py-3 text-label-md text-on-warning-container"
            >
                Data melebihi 100 peserta. Hanya 100 peserta pertama yang ditampilkan.
                Gunakan filter ujian di halaman Nilai Offline untuk memproses batch berikutnya.
            </div>

            <div
                v-if="pesanError"
                class="mt-4 rounded-xl border border-error-red/30 bg-error-container/30 px-4 py-3 text-label-md text-error-red"
            >
                {{ pesanError }}
            </div>

            <div
                v-if="props.peserta.length === 0"
                class="mt-5 rounded-xl border border-dashed border-outline-variant/60 px-4 py-8 text-center text-label-md text-text-muted"
            >
                Tidak ada peserta ujian offline yang bisa dinilai.
            </div>

            <template v-else>
                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[980px] text-left">
                        <thead>
                            <tr class="border-b border-outline-variant/40 text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                                <th class="px-2 py-3">No</th>
                                <th class="px-2 py-3">Peserta</th>
                                <th class="px-2 py-3">Ujian</th>
                                <th v-for="section in props.sections" :key="section.section_id" class="px-2 py-3">
                                    {{ section.nama }}
                                    <span class="block text-[10px] font-normal normal-case tracking-normal text-text-muted">
                                        Rentang {{ section.minimum }}–{{ section.maksimum }}
                                    </span>
                                </th>
                                <th class="px-2 py-3 text-right">Total</th>
                                <th class="px-2 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/25">
                            <tr v-for="(baris, index) in props.peserta" :key="baris.id">
                                <td class="px-2 py-3 align-top text-label-md text-text-muted">
                                    {{ index + 1 }}
                                </td>
                                <td class="px-2 py-3 align-top">
                                    <p class="text-body-md font-semibold text-text-heading">
                                        {{ baris.pengguna?.name || '-' }}
                                    </p>
                                    <p class="text-label-md text-text-muted">
                                        {{ baris.pengguna?.email || '-' }}
                                    </p>
                                    <p v-if="baris.pengguna?.nomor_identitas" class="text-label-md text-text-muted">
                                        {{ baris.pengguna.nomor_identitas }}
                                    </p>
                                </td>
                                <td class="px-2 py-3 align-top">
                                    <p class="text-label-md font-medium text-text-heading">
                                        {{ baris.ujian?.judul || '-' }}
                                    </p>
                                    <p class="mt-0.5 text-label-md text-text-muted">
                                        {{ formatDate(baris.jadwal?.tanggal) }}
                                    </p>
                                    <p class="text-label-md text-text-muted">
                                        {{ formatTimeRange(baris.jadwal) }}
                                    </p>
                                </td>
                                <td v-for="section in props.sections" :key="section.section_id" class="px-2 py-3 align-top">
                                    <BaseInput
                                        v-model="nilaiInput[baris.id][section.section_id]"
                                        type="number"
                                        inputmode="decimal"
                                        step="0.1"
                                        :min="section.minimum"
                                        :max="section.maksimum"
                                        :aria-label="`Nilai ${section.nama} untuk ${baris.pengguna?.name || 'peserta'}`"
                                        :error="Boolean(errorSection(baris, section))"
                                        class="min-w-[120px]"
                                    />
                                    <p v-if="errorSection(baris, section)" class="mt-1 text-xs text-error-red">
                                        {{ errorSection(baris, section) }}
                                    </p>
                                </td>
                                <td class="px-2 py-3 align-top text-right">
                                    <p class="text-body-md font-semibold tabular-nums text-text-heading">
                                        {{ statusPerBaris[baris.id]?.total ?? '-' }}
                                    </p>
                                </td>
                                <td class="px-2 py-3 align-top">
                                    <BaseBadge :variant="baris.sesi ? 'pastel-blue' : 'neutral'">
                                        {{ baris.sesi ? 'Sudah dinilai' : 'Belum diinput' }}
                                    </BaseBadge>
                                    <BaseBadge class="mt-1 block w-fit" :variant="statusInput(baris).variant">
                                        {{ statusInput(baris).label }}
                                    </BaseBadge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 flex flex-col gap-3 border-t border-outline-variant/30 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-label-md text-text-muted">
                        {{ barisAkanDisimpan.length }} peserta akan disimpan.
                        <span v-if="adaBarisTidakValid" class="text-error-red">
                            Perbaiki baris yang belum valid.
                        </span>
                    </p>

                    <div class="flex justify-end gap-2">
                        <BaseButton
                            type="button"
                            variant="secondary"
                            :disabled="form.processing"
                            @click="kembali"
                        >
                            Batal
                        </BaseButton>
                        <BaseButton
                            type="button"
                            :disabled="!bisaSimpan"
                            @click="submit"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Nilai Massal' }}
                        </BaseButton>
                    </div>
                </div>
            </template>
        </BaseCard>
    </TataLetakDasbor>
</template>
