<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { IconAlertTriangle, IconEdit, IconInfoCircle, IconPlus, IconTrash } from '@tabler/icons-vue';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
    form: { type: Object, required: true },
    cancelHref: { type: String, default: null },
    defaultEditing: { type: Boolean, default: false },
    locked: { type: Boolean, default: false },
    lockedMessage: { type: String, default: 'Program tes dipakai ujian aktif — konfigurasi skor dikunci.' },
});

const emit = defineEmits(['submit']);
const { confirm } = useConfirm();

const mengubahTabel = ref(props.defaultEditing);
const tabelInputs = ref(null);

let idBarisBerikutnya = 0;

function buatIdBaris() {
    idBarisBerikutnya += 1;

    return idBarisBerikutnya;
}

function buatBarisAwal() {
    const tabelKonversi = props.form.tabel_konversi || {};
    const kunciTabel = Object.keys(tabelKonversi)
        .map((kunci) => Number(kunci))
        .filter((kunci) => Number.isInteger(kunci))
        .sort((a, b) => a - b);
    const skorMentahMaksimum = Math.min(
        Math.max(Number(props.form.skor_mentah_maksimum) || 0, 1),
        500,
    );
    const jumlahBaris = Math.max(kunciTabel.length, skorMentahMaksimum + 1, 2);

    return Array.from({ length: jumlahBaris }, (_, index) => ({
        id: buatIdBaris(),
        nilai: tabelKonversi[index] ?? tabelKonversi[String(index)] ?? '',
    }));
}

const barisKonversi = ref(buatBarisAwal());

const adaErrorTabel = computed(() => Boolean(props.form.errors.tabel_konversi));

const tampilkanInputTabel = computed(() => mengubahTabel.value || adaErrorTabel.value);

const nilaiKonversiTerisi = computed(() => barisKonversi.value
    .map((baris) => baris.nilai)
    .filter((nilai) => nilai !== '' && nilai !== null && nilai !== undefined)
    .map((nilai) => Number(nilai))
    .filter((nilai) => Number.isFinite(nilai)));

const skorMentahMaksimum = computed(() => Math.max(barisKonversi.value.length - 1, 1));

const skorSkalaMinimum = computed(() => {
    if (nilaiKonversiTerisi.value.length === 0) {
        return Number(props.form.skor_skala_minimum) || 0;
    }

    return Math.min(...nilaiKonversiTerisi.value);
});

const skorSkalaMaksimum = computed(() => {
    if (nilaiKonversiTerisi.value.length === 0) {
        return Number(props.form.skor_skala_maksimum) || 1;
    }

    return Math.max(...nilaiKonversiTerisi.value);
});

const adaNilaiKonversi = computed(() => nilaiKonversiTerisi.value.length > 0);

const rentangSkor = computed(() => (
    adaNilaiKonversi.value
        ? `${skorSkalaMinimum.value}–${skorSkalaMaksimum.value}`
        : '—'
));

watch(
    barisKonversi,
    () => {
        props.form.tabel_konversi = Object.fromEntries(
            barisKonversi.value.map((baris, index) => [String(index), baris.nilai]),
        );
        props.form.skor_mentah_maksimum = skorMentahMaksimum.value;
        props.form.skor_skala_minimum = skorSkalaMinimum.value;
        props.form.skor_skala_maksimum = skorSkalaMaksimum.value;
    },
    { deep: true, immediate: true },
);

function mulaiUbahTabel() {
    if (props.locked) return;

    mengubahTabel.value = true;

    nextTick(() => {
        tabelInputs.value?.querySelector('input')?.focus();
    });
}

function tambahBaris() {
    if (props.locked || !tampilkanInputTabel.value || barisKonversi.value.length >= 501) return;

    const barisBaru = {
        id: buatIdBaris(),
        nilai: '',
    };

    barisKonversi.value.push(barisBaru);

    nextTick(() => {
        tabelInputs.value?.querySelector(`#konversi-${barisBaru.id}`)?.focus();
    });
}

async function hapusBaris(index) {
    if (props.locked || !tampilkanInputTabel.value || barisKonversi.value.length <= 2) return;

    const disetujui = await confirm(
        `Hapus Raw ${index}? Baris setelahnya akan bergeser dan skor mentah maksimum berkurang.`,
    );

    if (!disetujui) return;

    barisKonversi.value.splice(index, 1);
}

function nilaiTampil(baris) {
    return baris.nilai === '' || baris.nilai === null || baris.nilai === undefined
        ? '—'
        : baris.nilai;
}
</script>

<template>
    <form class="space-y-5" @submit.prevent="emit('submit')">
        <p
            v-if="locked"
            class="rounded-xl bg-surface-container px-4 py-3 text-label-md text-text-muted"
        >
            {{ lockedMessage }}
        </p>

        <div>
            <div class="mb-3 flex items-start justify-between gap-3">
                <h3 class="text-title-md font-semibold text-text-heading">Tabel Konversi</h3>
                <BaseButton
                    v-if="!tampilkanInputTabel"
                    type="button"
                    variant="secondary"
                    size="sm"
                    class="shrink-0"
                    :disabled="locked"
                    @click="mulaiUbahTabel"
                >
                    <IconEdit :size="16" />
                    Ubah
                </BaseButton>
            </div>

            <div class="mb-3 rounded-2xl border border-outline-variant/30 bg-surface-container-lowest px-4 py-3">
                <div class="flex items-start gap-3">
                    <BaseIconBadge :size="36">
                        <IconInfoCircle :size="18" />
                    </BaseIconBadge>
                    <div class="min-w-0">
                        <p class="text-label-md font-semibold text-text-heading">Tentang tabel konversi</p>
                        <p class="mt-1 text-body-md text-text-muted">
                            Raw (skor mentah) adalah jumlah jawaban benar pada section ini. Skor minimum dan maksimum dihitung otomatis dari nilai pada tabel.
                        </p>
                        <p class="mt-1 text-label-md text-text-muted">
                            Semua baris Raw dari 0 sampai maksimum wajib diisi. Nilai skor skala berada pada rentang 0–1000.
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-pastel-purple px-3 py-1 text-label-md font-medium text-text-heading">
                                Raw 0–{{ skorMentahMaksimum }}
                            </span>
                            <span class="rounded-full bg-pastel-blue px-3 py-1 text-label-md font-medium text-text-heading">
                                Skor {{ rentangSkor }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="tampilkanInputTabel"
                class="mb-3 rounded-2xl border border-warning/40 bg-warning-container px-4 py-3"
            >
                <div class="flex items-start gap-3">
                    <IconAlertTriangle :size="18" class="mt-0.5 shrink-0 text-warning" />
                    <div class="min-w-0">
                        <p class="text-label-md font-semibold text-on-warning-container">Perhatian saat mengubah baris</p>
                        <p class="mt-1 text-body-md text-on-warning-container">
                            Nilai konversi harus tidak menurun. Menambah atau menghapus baris akan mengubah skor mentah maksimum — pastikan tidak kurang dari jumlah soal section.
                        </p>
                    </div>
                </div>
            </div>
            <div class="rounded-2xl border border-outline-variant/40">
                <div
                    ref="tabelInputs"
                    class="grid grid-cols-1 gap-px bg-outline-variant/30 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5"
                >
                    <div
                        v-for="(baris, index) in barisKonversi"
                        :key="baris.id"
                        class="flex items-center gap-2 bg-surface-white px-3 py-2"
                    >
                        <label
                            v-if="tampilkanInputTabel"
                            :for="`konversi-${baris.id}`"
                            class="shrink-0 whitespace-nowrap text-label-md text-text-muted"
                        >
                            Raw {{ index }}
                        </label>
                        <span v-else class="shrink-0 whitespace-nowrap text-label-md text-text-muted">
                            Raw {{ index }}
                        </span>
                        <input
                            v-if="tampilkanInputTabel"
                            :id="`konversi-${baris.id}`"
                            v-model.number="baris.nilai"
                            type="number"
                            min="0"
                            max="1000"
                            placeholder="Skor"
                            :aria-label="`Skor skala untuk Raw ${index} (jumlah jawaban benar)`"
                            required
                            :disabled="locked"
                            class="min-w-0 flex-1 rounded-xl border border-outline-variant bg-surface-container-lowest px-2 py-1.5 text-label-md text-text-body focus:border-secondary focus:outline-none"
                        />
                        <span v-else class="text-label-md font-semibold text-text-heading">
                            {{ nilaiTampil(baris) }}
                        </span>
                        <BaseIconButton
                            v-if="tampilkanInputTabel"
                            variant="ghost-danger"
                            :size="28"
                            :disabled="locked || barisKonversi.length <= 2"
                            :title="`Hapus Raw ${index}`"
                            :aria-label="`Hapus Raw ${index}`"
                            @click="hapusBaris(index)"
                        >
                            <IconTrash :size="16" />
                        </BaseIconButton>
                    </div>
                    <button
                        v-if="tampilkanInputTabel"
                        type="button"
                        class="flex min-h-[44px] items-center justify-center gap-1.5 bg-surface-white px-2 py-2 text-label-md font-semibold text-primary transition-colors hover:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-inset focus:ring-secondary/40 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="locked || barisKonversi.length >= 501"
                        title="Tambah baris"
                        aria-label="Tambah baris"
                        @click="tambahBaris"
                    >
                        <IconPlus :size="16" />
                        <span class="hidden sm:inline">Tambah</span>
                    </button>
                </div>
            </div>
            <p v-if="form.errors.tabel_konversi" class="mt-1 text-xs text-error-red">{{ form.errors.tabel_konversi }}</p>
            <p v-if="form.errors.skor_mentah_maksimum" class="mt-1 text-xs text-error-red">{{ form.errors.skor_mentah_maksimum }}</p>
            <p v-if="form.errors.skor_skala_minimum" class="mt-1 text-xs text-error-red">{{ form.errors.skor_skala_minimum }}</p>
            <p v-if="form.errors.skor_skala_maksimum" class="mt-1 text-xs text-error-red">{{ form.errors.skor_skala_maksimum }}</p>
        </div>

        <BaseFormActions
            v-if="tampilkanInputTabel"
            :processing="form.processing"
            :disabled="locked"
            :cancel-href="cancelHref"
        />
    </form>
</template>
