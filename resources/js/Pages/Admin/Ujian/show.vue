<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import { computed, ref, watch } from 'vue';
import { IconEdit, IconEye } from '@tabler/icons-vue';
import { useToast } from '@/Composables/useToast';
import QuestionArrangement from './Components/QuestionArrangement.vue';

const props = defineProps({
    ujian: { type: Object, required: true },
    ringkasanWaktu: { type: Object, default: () => ({}) },
    partSoal: { type: Array, default: () => [] },
    partSoalPerPart: { type: Object, default: () => ({}) },
    soalPerPart: { type: Object, default: () => ({}) },
    susunanTerkunci: { type: Boolean, default: false },
});

const page = usePage();
const toast = useToast();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const punyaIzin = (nama) => userPermissions.value.includes(nama);
const canPreview = computed(() => punyaIzin('admin.ujian.pratinjau'));
const canArrange = computed(() => punyaIzin('admin.ujian.part.susunan'));
const canViewDaftar = computed(() => punyaIzin('admin.ujian.daftar'));
const daftarUrl = computed(() => route('admin.ujian.daftar', {
    program_tes_id: props.ujian.program_tes_id,
    pelaksanaan: props.ujian.pelaksanaan,
}));
const terkunciSusunan = computed(() => props.susunanTerkunci || !canArrange.value);

const activeSectionId = ref(String(props.ujian.part_ujian?.[0]?.id || ''));
const activePartId = ref('');
const localOrders = ref({});
const blocksBySection = ref({});
const dirtySections = ref({});
const arrangementEditing = ref(false);

const isOffline = computed(() => props.ujian.pelaksanaan === 'offline');

const lingkupLabel = computed(() => {
    if (props.ujian.lingkup === 'umum') return 'Semua Prodi';

    const namaProgramStudi = (props.ujian.program_studi || []).map((programStudi) => programStudi.nama).join(', ');

    return namaProgramStudi !== '' ? `Prodi: ${namaProgramStudi}` : 'Prodi Tertentu';
});

const pesanWaktu = computed(() => {
    if (!props.ringkasanWaktu || props.ringkasanWaktu.durasiValid) return null;

    if (props.ringkasanWaktu.adaSectionTanpaDurasi) {
        return `Section berikut belum memiliki durasi: ${(props.ringkasanWaktu.sectionTanpaDurasi || []).join(', ')}.`;
    }

    return `Total durasi section (${props.ringkasanWaktu.totalDurasiSectionMenit} menit) melebihi durasi total ujian (${props.ujian.durasi_menit} menit).`;
});

const sectionTabs = computed(() => (props.ujian.part_ujian || []).map((partUjian) => ({
    value: String(partUjian.id),
    label: partUjian.section?.nama || partUjian.judul || 'Section',
    count: questionRowsFor(partUjian.id).length,
})));

const activeSection = computed(() => (props.ujian.part_ujian || []).find(
    (partUjian) => String(partUjian.id) === activeSectionId.value,
));

const isReadingSection = computed(() => activeSection.value?.section?.system_key === 'reading');
const urutanTerkunci = computed(() => terkunciSusunan.value || !isReadingSection.value);

const pesanUrutanTerkunci = computed(() => {
    if (props.susunanTerkunci) {
        return 'Ujian sudah memiliki jadwal atau sesi — susunan soal dikunci.';
    }

    if (!canArrange.value) {
        return 'Anda tidak memiliki izin mengubah susunan soal.';
    }

    return 'Urutan soal hanya dapat diubah pada section Reading.';
});

const aturanUrutanTeks = computed(() => {
    if (isReadingSection.value) {
        return 'Pada Reading, urutan soal hanya dapat diubah di dalam materi soal yang sama; soal standalone dapat diurutkan bebas.';
    }

    return 'Urutan soal pada section ini tidak dapat diubah. Hanya section Reading yang dapat diatur urutannya.';
});

function stripHtml(html) {
    const div = document.createElement('div');
    div.innerHTML = html || '';

    return (div.textContent || '').trim();
}

function questionRowsFor(partUjianId) {
    return props.soalPerPart[partUjianId] || [];
}

function partIdsFor(partUjianId) {
    const pivotPartIds = (props.partSoalPerPart[partUjianId] || [])
        .slice()
        .sort((left, right) => (left.urutan || 0) - (right.urutan || 0))
        .map((row) => String(row.part_soal_id));
    const questionPartIds = questionRowsFor(partUjianId)
        .map((row) => String(row.soal?.part_soal_id || 'none'));

    return [...new Set([...pivotPartIds, ...questionPartIds])];
}

function partNameFor(partId) {
    if (partId === 'none') return 'Tanpa Part';

    return props.partSoal.find((part) => String(part.id) === partId)?.nama || 'Part Soal';
}

function firstPartIdFor(partUjianId) {
    return partIdsFor(partUjianId)[0] || '';
}

const partTabs = computed(() => {
    if (!activeSection.value) return [];

    const partUjianId = activeSection.value.id;
    const questionRows = questionRowsFor(partUjianId);

    return partIdsFor(partUjianId).map((partId) => ({
        value: partId,
        label: partNameFor(partId),
        count: questionRows.filter((row) => String(row.soal?.part_soal_id || 'none') === partId).length,
    }));
});

function savedOrderFor(partUjianId) {
    return (props.soalPerPart[partUjianId] || [])
        .slice()
        .sort((a, b) => (a.urutan || 0) - (b.urutan || 0))
        .map((row) => row.soal_id);
}

function updateDirty(partUjianId) {
    const current = localOrders.value[partUjianId] || [];
    const saved = savedOrderFor(partUjianId);
    dirtySections.value[partUjianId] = JSON.stringify(current) !== JSON.stringify(saved);
}

function initLocalOrders(partUjianId) {
    localOrders.value[partUjianId] = savedOrderFor(partUjianId);
}

function buildBlocks(partUjianId) {
    const urutan = localOrders.value[partUjianId] || [];
    const byId = {};

    for (const row of props.soalPerPart[partUjianId] || []) {
        byId[row.soal_id] = row;
    }

    const blocks = [];
    const blockByKey = new Map();

    for (const questionId of urutan) {
        const row = byId[questionId];
        if (!row) continue;

        const partSoalId = row.soal?.part_soal_id ? String(row.soal.part_soal_id) : 'none';
        const materiSoalId = row.soal?.materi_soal_id ? String(row.soal.materi_soal_id) : null;
        const blockKey = `${partSoalId}|${materiSoalId || 'none'}`;
        let block = blockByKey.get(blockKey);

        if (!block) {
            const materiSoal = row.soal?.materi_soal;

            block = {
                key: `block-${blockKey}`,
                partSoalId,
                materiSoalId,
                title: materiSoalId
                    ? (stripHtml(materiSoal?.judul) || 'Materi Soal')
                    : 'Soal Standalone',
                isStandalone: materiSoalId === null,
                hasAudio: Boolean(materiSoal?.url_audio),
                questions: [],
            };
            blockByKey.set(blockKey, block);
            blocks.push(block);
        }

        block.questions.push({
            key: `q-${questionId}`,
            soalId: questionId,
            row,
        });
    }

    return blocks;
}

function initBlocks(partUjianId) {
    blocksBySection.value[partUjianId] = buildBlocks(partUjianId);
}

function initializeSection(partUjianId) {
    if (!partUjianId) return;

    initLocalOrders(partUjianId);
    initBlocks(partUjianId);
    dirtySections.value[partUjianId] = false;
}

function selectSection(value) {
    activeSectionId.value = String(value);
}

function selectPart(value) {
    activePartId.value = String(value);
}

function questionPartId(partUjianId, questionId) {
    const row = questionRowsFor(partUjianId).find((item) => item.soal_id === questionId);

    return String(row?.soal?.part_soal_id || 'none');
}

const visibleBlocks = computed(() => (blocksBySection.value[activeSectionId.value] || [])
    .filter((block) => block.partSoalId === activePartId.value));

function onSectionSort(partUjianId, partId, orderedQuestionIds) {
    if (urutanTerkunci.value) return;

    let questionIndex = 0;
    localOrders.value[partUjianId] = (localOrders.value[partUjianId] || []).map((questionId) => {
        if (questionPartId(partUjianId, questionId) !== partId) return questionId;

        return orderedQuestionIds[questionIndex++];
    });

    initBlocks(partUjianId);
    updateDirty(partUjianId);
}

function cancelArrangement(partUjian) {
    initializeSection(partUjian.id);
}

function saveArrangement(partUjian) {
    if (urutanTerkunci.value) return;

    const urutan = localOrders.value[partUjian.id] || [];
    const soalOrders = urutan.map((soalId, index) => ({
        soal_id: soalId,
        nomor: index + 1,
    }));

    router.patch(route('admin.ujian.part.susunan', [props.ujian.id, partUjian.id]), {
        urutan_soal: soalOrders,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            initializeSection(partUjian.id);
        },
        onError: (errors) => {
            toast.error(errors.urutan_soal || 'Gagal menyimpan urutan soal.');
        },
    });
}

watch(activeSectionId, (value) => {
    activePartId.value = firstPartIdFor(value);
    initializeSection(value);
}, { immediate: true });

watch(partTabs, (tabs) => {
    if (!tabs.some((tab) => tab.value === activePartId.value)) {
        activePartId.value = tabs[0]?.value || '';
    }
}, { immediate: true });
</script>

<template>
    <Head :title="ujian.judul" />
    <TataLetakDasbor
        :title="ujian.judul"
        :back-href="canViewDaftar ? daftarUrl : null"
        :prefer-history="false"
        back-label="Daftar Ujian"
    >
        <template v-if="!isOffline && canPreview" #header-actions>
            <BaseButton
                :href="route('admin.ujian.pratinjau', ujian.id)"
                variant="secondary"
                size="sm"
            >
                <IconEye :size="16" />
                Pratinjau Ujian
            </BaseButton>
        </template>

        <div>
            <BaseCard padding="p-5" class="mb-4">
                <p class="text-label-md text-text-muted">
                    {{ ujian.mode === 'tryout' ? 'Try Out' : 'Ujian Resmi' }}
                    <template v-if="isOffline"> · Offline</template>
                    · {{ lingkupLabel }}
                </p>

                <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-label-md text-text-muted">
                    <span>Durasi total ujian: <strong class="text-text-heading">{{ ujian.durasi_menit }} menit</strong></span>
                    <span v-if="!isOffline">Total durasi section: <strong class="text-text-heading">{{ ringkasanWaktu.totalDurasiSectionMenit ?? '-' }} menit</strong></span>
                </div>

                <div v-if="!isOffline && pesanWaktu" class="mt-4 rounded-2xl border border-warning/40 bg-warning-container px-4 py-3">
                    <p class="text-label-md font-semibold text-on-warning-container">Konfigurasi waktu belum valid</p>
                    <p class="mt-1 text-body-md text-on-warning-container">{{ pesanWaktu }}</p>
                </div>

                <div v-if="!isOffline" class="mt-5 border-t border-outline-variant/30 pt-4">
                    <h2 class="text-title-lg font-semibold text-text-heading">Soal Ujian</h2>
                    <p class="mt-1 text-body-md text-text-muted">
                        Pilih section dan part soal. {{ aturanUrutanTeks }}
                    </p>
                </div>

                <div v-else class="mt-5 rounded-2xl border border-outline-variant/40 bg-surface-container-lowest px-4 py-3">
                    <p class="text-label-md font-semibold text-text-heading">Ujian Offline</p>
                    <p class="mt-1 text-body-md text-text-muted">
                        Ujian ini tidak menggunakan bank soal. Jadwal, kapasitas, dan pendaftaran dikelola melalui menu penjadwalan.
                    </p>
                </div>
            </BaseCard>

            <template v-if="!isOffline">
            <div class="relative">
                <div
                    v-if="sectionTabs.length"
                    class="flex min-w-0 items-end gap-1"
                >
                    <div class="min-w-0 flex-1">
                        <BaseTabsChrome
                            :items="sectionTabs"
                            :model-value="activeSectionId"
                            aria-label="Section ujian"
                            class="relative z-10 -mb-px px-5"
                            @update:model-value="selectSection"
                        />
                    </div>
                </div>
            </div>

            <div v-if="activeSection" class="min-w-0">
                <BaseCard :padding="false" class="border-t-0!">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant/30 px-5 py-3">
                        <div class="inline-flex min-w-0 max-w-full items-center gap-1">
                            <BaseTabs
                                :items="partTabs"
                                :model-value="activePartId"
                                aria-label="Part soal"
                                class="min-w-0 max-w-full"
                                @update:model-value="selectPart"
                            />
                        </div>
                        <div
                            v-if="isReadingSection && visibleBlocks.length && !terkunciSusunan"
                            class="flex items-center gap-2"
                        >
                            <BaseButton
                                v-if="!arrangementEditing"
                                variant="secondary"
                                size="sm"
                                @click="arrangementEditing = true"
                            >
                                <IconEdit :size="16" />
                                Edit urutan
                            </BaseButton>
                            <BaseButton
                                v-else-if="!dirtySections[activeSection.id]"
                                variant="secondary"
                                size="sm"
                                @click="arrangementEditing = false"
                            >
                                Selesai
                            </BaseButton>
                        </div>
                    </div>

                    <QuestionArrangement
                        :ujian="ujian"
                        :part-ujian="activeSection"
                        :blocks="visibleBlocks"
                        :part-id="activePartId"
                        :soal-per-part="soalPerPart"
                        :orders="localOrders"
                        :dirty-sections="dirtySections"
                        :editing="arrangementEditing"
                        :locked="urutanTerkunci"
                        :locked-message="pesanUrutanTerkunci"
                        :is-reading="isReadingSection"
                        embedded
                        @update:editing="arrangementEditing = $event"
                        @sort="onSectionSort"
                        @save-arrangement="saveArrangement"
                        @cancel-arrangement="cancelArrangement"
                    />
                </BaseCard>
            </div>

            <div v-else class="py-10 text-center text-body-md text-text-muted">
                Belum ada part ujian.
            </div>
            </template>
        </div>
    </TataLetakDasbor>
</template>
