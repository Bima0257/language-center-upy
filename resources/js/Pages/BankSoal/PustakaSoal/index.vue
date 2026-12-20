<script setup>
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import TataLetakDasbor from "@/Layouts/TataLetakDasbor.vue";
import UploadProgressBar from "@/Components/Shared/UploadProgressBar.vue";
import EmptyState from "@/Components/Shared/EmptyState.vue";
import Pagination from "@/Components/Shared/Pagination.vue";
import UserGuide from "@/Components/Shared/UserGuide.vue";
import KelompokSoalPustaka from "@/Pages/BankSoal/PustakaSoal/Components/KelompokSoalPustaka.vue";
import EditMateriSoalModal from "@/Pages/BankSoal/PustakaSoal/Components/EditMateriSoalModal.vue";
import EditSoalModal from "@/Pages/BankSoal/PustakaSoal/Components/EditSoalModal.vue";
import TambahSoalMateriModal from "@/Pages/BankSoal/PustakaSoal/Components/TambahSoalMateriModal.vue";
import KunciJawabanModal from "@/Pages/BankSoal/PustakaSoal/Components/KunciJawabanModal.vue";
import RingkasanProgramTesPustaka from "@/Pages/BankSoal/PustakaSoal/Components/RingkasanProgramTesPustaka.vue";
import RingkasanBankSoalPustaka from "@/Pages/BankSoal/PustakaSoal/Components/RingkasanBankSoalPustaka.vue";
import { IconBook, IconKey, IconSearch, IconTrash, IconX } from "@tabler/icons-vue";
import { ref, computed, watch } from "vue";
import { useConfirm } from "@/Composables/useConfirm";
import { useUploadProgress } from "@/Composables/useUploadProgress";

const confirm = useConfirm();
const page = usePage();

const props = defineProps({
    soal: { type: Object, default: () => ({ data: [] }) },
    nomorSoalSebelum: { type: Number, default: 0 },
    programTes: { type: Array, default: () => [] },
    bankSoal: { type: Array, default: () => [] },
    bankSoalTerpilih: { type: Object, default: null },
    bankTerkunci: { type: Boolean, default: false },
    opsiSection: { type: Array, default: () => [] },
    partSoal: { type: Array, default: () => [] },
    materiYatim: { type: Array, default: () => [] },
    kebijakanMateriSoal: { type: Array, default: () => [] },
    filter: { type: Object, default: () => ({}) },
    bankSoalTerpilihId: { type: [String, null], default: null },
    programTesTerpilihId: { type: [String, null], default: null },
});

const bankSoalTerpilihId = ref(props.bankSoalTerpilihId || props.filter.bank_soal_id || "");
const programTesTerpilihId = ref(props.programTesTerpilihId || props.filter.program_tes_id || "");
const partSoalDariFilter = props.partSoal.find(
    (part) => String(part.id) === String(props.filter.part_soal_id) &&
        String(part.bank_soal_id) === String(bankSoalTerpilihId.value),
);
const sectionTerpilih = ref(
    props.filter.section || partSoalDariFilter?.section_id || props.opsiSection[0]?.value || "",
);
const partSoalPertama = props.partSoal.find(
    (part) => String(part.bank_soal_id) === String(bankSoalTerpilihId.value) &&
        String(part.section_id) === String(sectionTerpilih.value),
);
const partSoalTerpilihId = ref(props.filter.part_soal_id || partSoalPertama?.id || "");
const search = ref("");
const soalTerpilih = ref([]);
const showKunciJawaban = ref(false);

const createParams = computed(() => {
    const p = {};
    if (bankSoalTerpilihId.value) p.bank_soal_id = bankSoalTerpilihId.value;
    if (sectionTerpilih.value) p.section = sectionTerpilih.value;
    if (partSoalTerpilihId.value) p.part_soal_id = partSoalTerpilihId.value;
    return p;
});

const ringkasanProgramTes = computed(() => {
    const groups = new Map(props.programTes.map((programTes) => [String(programTes.id), {
        id: programTes.id,
        kode: programTes.kode,
        nama: programTes.nama,
        jumlahBankSoal: 0,
        jumlahSoal: 0,
    }]));

    props.bankSoal.forEach((bank) => {
        const group = groups.get(String(bank.program_tes_id));
        if (!group) return;

        group.jumlahBankSoal += 1;
        group.jumlahSoal += Number(bank.soal_count ?? 0);
    });

    return Array.from(groups.values()).sort((left, right) => left.nama.localeCompare(right.nama, 'id'));
});

const ringkasanBankSoal = computed(() => props.bankSoal.map((bank) => ({
    id: bank.id,
    nama: bank.nama,
    jumlahSoal: Number(bank.soal_count ?? 0),
})));

const bankSoalTerpilih = computed(() => props.bankSoalTerpilih || props.bankSoal.find(
    (bank) => String(bank.id) === String(bankSoalTerpilihId.value),
) || null);

const bankIsLocked = computed(() =>
    props.bankTerkunci || Number(bankSoalTerpilih.value?.part_ujian_count || 0) > 0,
);
const isSuperadmin = computed(() => (page.props.auth?.roles || []).includes('superadmin'));
const bolehUbahKontenTerkunci = computed(() => !bankIsLocked.value || isSuperadmin.value);

function programTesUrl(programTesId) {
    return `${route('pustaka-soal.daftar')}?program_tes_id=${encodeURIComponent(programTesId)}`;
}

function bankSoalUrl(bankSoalId) {
    const params = new URLSearchParams({ bank_soal_id: String(bankSoalId) });

    if (programTesTerpilihId.value) {
        params.set('program_tes_id', String(programTesTerpilihId.value));
    }

    return `${route('pustaka-soal.daftar')}?${params.toString()}`;
}

const backToBankSoalUrl = computed(() => programTesTerpilihId.value
    ? route('pustaka-soal.bank-soal.program-tes', programTesTerpilihId.value)
    : route('pustaka-soal.bank-soal.daftar'));

const pageBackUrl = computed(() => {
    if (bankSoalTerpilihId.value) return backToBankSoalUrl.value;
    if (programTesTerpilihId.value) {
        return route('pustaka-soal.bank-soal.program-tes', programTesTerpilihId.value);
    }

    return null;
});

const tabsSection = computed(() => props.opsiSection.map((section) => ({
    value: String(section.value),
    label: section.label,
})));

const partSoalUntukSection = computed(() => props.partSoal
    .filter((part) =>
        String(part.bank_soal_id) === String(bankSoalTerpilihId.value) &&
        String(part.section_id) === String(sectionTerpilih.value),
    )
    .sort((left, right) => {
        const urutanKiri = Number(left.urutan ?? 999999);
        const urutanKanan = Number(right.urutan ?? 999999);

        if (urutanKiri !== urutanKanan) return urutanKiri - urutanKanan;

        return String(left.id).localeCompare(String(right.id));
    }));

function partTabLabel(part) {
    const sectionName = props.opsiSection.find(
        (section) => String(section.value) === String(part.section_id),
    )?.label?.trim();

    if (!sectionName || !part.nama.toLowerCase().startsWith(sectionName.toLowerCase())) {
        return part.nama;
    }

    const tanpaSection = part.nama.slice(sectionName.length).trim();

    return /^part\b/i.test(tanpaSection) ? tanpaSection : part.nama;
}

const tabsPartSoal = computed(() => partSoalUntukSection.value.map((part) => ({
    value: String(part.id),
    label: partTabLabel(part),
})));

const izinAkses = computed(() => page.props.auth?.permissions || []);
const punyaIzin = (nama) => izinAkses.value.includes(nama);

const canViewKunciJawaban = computed(() => punyaIzin("pustaka-soal.kunci-jawaban"));
const canUpdateSoal = computed(() => punyaIzin("pustaka-soal.perbarui"));
const canDeleteSoal = computed(() => punyaIzin("pustaka-soal.hapus"));
const canBulkDeleteSoal = computed(() => punyaIzin("pustaka-soal.hapus-massal"));
const canQuickAddSoal = computed(() => punyaIzin("pustaka-soal.simpan"));
const canEditMateri = computed(() => punyaIzin("pustaka-soal.materi-soal.perbarui"));
const canDeleteMateri = computed(() => punyaIzin("pustaka-soal.materi-soal.hapus"));
const canDeleteMedia = computed(() => punyaIzin("pustaka-soal.materi-soal.media.hapus"));

const canCreateSoal = computed(() => Boolean(
    !bankIsLocked.value &&
    punyaIzin("pustaka-soal.tambah") &&
    punyaIzin("pustaka-soal.simpan") &&
    tabsSection.value.length &&
    tabsPartSoal.value.length &&
    sectionTerpilih.value &&
    partSoalTerpilihId.value,
));

function onSectionChange(value) {
    sectionTerpilih.value = String(value);
    partSoalTerpilihId.value = String(partSoalUntukSection.value[0]?.id || '');
    applyFilters();
}

function onPartSoalChange(value) {
    partSoalTerpilihId.value = String(value);
    applyFilters();
}

const expandedPassages = ref({});
const editingPassageId = ref(null);
const addingPassageId = ref(null);
const editingSoalId = ref(null);

const editingSoal = computed(() => {
    if (!editingSoalId.value) return null;

    return props.soal.data.find(
        (question) => String(question.id) === String(editingSoalId.value),
    ) || null;
});

const editSoalForm = useForm({
    bank_soal_id: "",
    section_id: "",
    part_soal_id: "",
    materi_soal_id: null,
    teks_soal: "",
    pilihan_a: "",
    pilihan_b: "",
    pilihan_c: "",
    pilihan_d: "",
    kunci_jawaban: "",
});

const editingMateriSoal = computed(() => {
    if (!editingPassageId.value) return null;

    return [...props.soal.data.map((question) => question.materi_soal), ...props.materiYatim]
        .find((materiSoal) => materiSoal && String(materiSoal.id) === String(editingPassageId.value)) || null;
});

const materiSoalForm = useForm({
    judul: "",
    isi_teks: "",
    berkas_audio: null,
    berkas_gambar: null,
});

const quickQuestionForm = useForm({
    materi_soal_id: null,
    bank_soal_id: "",
    section_id: "",
    part_soal_id: "",
    teks_soal: "",
    pilihan_a: "",
    pilihan_b: "",
    pilihan_c: "",
    pilihan_d: "",
    kunci_jawaban: "",
});

const optionKeys = ["A", "B", "C", "D"];

function materialForSection(bankId, sectionId) {
    return policyForBankAndSection(bankId, sectionId)?.materi || null;
}

function policyForBankAndSection(bankId, sectionId) {
    const bank = props.bankSoal.find((item) => String(item.id) === String(bankId));

    return props.kebijakanMateriSoal.find(p =>
        String(p.program_tes_id) === String(bank?.program_tes_id) &&
        String(p.section_id) === String(sectionId),
    ) || null;
}

const editingMateriPolicy = computed(() => policyForBankAndSection(
    bankSoalTerpilihId.value,
    sectionTerpilih.value,
));

function namaSectionDariId(sectionId) {
    return props.opsiSection.find(s => String(s.value) === String(sectionId))?.label || '';
}

function stripHtml(html) {
    const div = document.createElement("div");
    div.innerHTML = html || "";
    return div.textContent || "";
}

const quickIsAudio = computed(
    () => materialForSection(quickQuestionForm.bank_soal_id, quickQuestionForm.section_id) === "audio",
);

function materiSoalTypeLabel(materiSoal) {
    if (!materiSoal) return "Teks";
    if (materiSoal.memiliki_audio) return "Audio";
    if (materiSoal.memiliki_gambar) return "Gambar";
    return "Teks";
}

function isPassageExpanded(id) {
    return !!expandedPassages.value[id];
}

function togglePassage(id) {
    expandedPassages.value[id] = !expandedPassages.value[id];
}

function startEditPassage(materiSoal) {
    if (!bolehUbahKontenTerkunci.value || !canEditMateri.value) return;

    editingPassageId.value = materiSoal.id;
    materiSoalForm.clearErrors();
    materiSoalForm.reset();
    materiSoalForm.judul = materiSoal.judul;
    materiSoalForm.isi_teks = materiSoal.isi_teks || "";
}

function cancelEditPassage() {
    editingPassageId.value = null;
    materiSoalForm.reset();
}

function savePassage() {
    if (!editingMateriSoal.value || !bolehUbahKontenTerkunci.value || !canEditMateri.value) return;

    materiSoalForm
        .transform((data) => ({ ...data, _method: "put" }))
        .post(route("pustaka-soal.materi-soal.perbarui", editingMateriSoal.value.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                editingPassageId.value = null;
                materiSoalForm.reset();
                router.reload({
                    only: ["soal", "materiYatim"],
                    preserveState: true,
                    preserveScroll: true,
                });
            },
        });
}

function startEditSoal(question) {
    if (!bolehUbahKontenTerkunci.value || !canUpdateSoal.value) return;

    editingSoalId.value = question.id;
    editSoalForm.clearErrors();
    editSoalForm.reset();
    editSoalForm.bank_soal_id = question.bank_soal_id || "";
    editSoalForm.section_id = question.section_id || "";
    editSoalForm.part_soal_id = question.part_soal_id || "";
    editSoalForm.materi_soal_id = question.materi_soal_id || null;
    editSoalForm.teks_soal = question.teks_soal || "";
    editSoalForm.pilihan_a = question.pilihan_a || "";
    editSoalForm.pilihan_b = question.pilihan_b || "";
    editSoalForm.pilihan_c = question.pilihan_c || "";
    editSoalForm.pilihan_d = question.pilihan_d || "";
    editSoalForm.kunci_jawaban = question.kunci_jawaban || "";
}

function cancelEditSoal() {
    editingSoalId.value = null;
    editSoalForm.reset();
}

function saveEditSoal() {
    if (!editingSoal.value || !bolehUbahKontenTerkunci.value || !canUpdateSoal.value) return;

    editSoalForm.put(route("pustaka-soal.perbarui", editingSoal.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingSoalId.value = null;
            editSoalForm.reset();
            router.reload({
                only: ["soal"],
                preserveState: true,
                preserveScroll: true,
            });
        },
    });
}

async function removePassageMedia(materiSoal, jenisMedia) {
    if (!bolehUbahKontenTerkunci.value || !canDeleteMedia.value) return;

    const label = jenisMedia === 'audio' ? 'audio' : 'gambar';
    if (!(await confirm.confirm(`Hapus ${label} dari materi soal "${stripHtml(materiSoal.judul)}"?`))) return;

    router.delete(route('pustaka-soal.materi-soal.media.hapus', [materiSoal.id, jenisMedia]), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => router.reload({ only: ['soal', 'materiYatim'], preserveState: true, preserveScroll: true }),
    });
}

const { showUploadProgress, uploadLabel, mediaType, uploadPercentage } = useUploadProgress(materiSoalForm);

function openQuickAdd(materiSoal) {
    if (bankIsLocked.value || !canQuickAddSoal.value) return;

    addingPassageId.value = materiSoal.id;
    quickQuestionForm.clearErrors();
    quickQuestionForm.reset();
    quickQuestionForm.materi_soal_id = materiSoal.id;
    quickQuestionForm.bank_soal_id = bankSoalTerpilihId.value;
    quickQuestionForm.section_id = sectionTerpilih.value;
    quickQuestionForm.part_soal_id = partSoalTerpilihId.value;
}

function closeQuickAdd() {
    addingPassageId.value = null;
    quickQuestionForm.reset();
}

function saveQuickQuestion() {
    if (bankIsLocked.value || !canQuickAddSoal.value) return;

    quickQuestionForm
        .transform((data) => ({
            materi_soal_id: data.materi_soal_id,
            bank_soal_id: data.bank_soal_id,
            soal: [
                {
                    section_id: data.section_id,
                    part_soal_id: data.part_soal_id,
                    teks_soal: data.teks_soal,
                    pilihan_a: data.pilihan_a,
                    pilihan_b: data.pilihan_b,
                    pilihan_c: data.pilihan_c,
                    pilihan_d: data.pilihan_d,
                    kunci_jawaban: data.kunci_jawaban,
                },
            ],
        }))
        .post(route("pustaka-soal.simpan"), {
            preserveScroll: true,
            onSuccess: () => {
                addingPassageId.value = null;
                quickQuestionForm.reset();
                router.reload({
                    only: ["soal"],
                    preserveState: true,
                    preserveScroll: true,
                });
            },
        });
}

async function deletePassage(materiSoal) {
    if (bankIsLocked.value || !canDeleteMateri.value) return;

    if (
        !(await confirm.confirm(
            `Hapus materi soal "${stripHtml(materiSoal.judul)}"?`,
        ))
    )
        return;
    router.delete(route("pustaka-soal.materi-soal.hapus", materiSoal.id), {
        preserveScroll: true,
        preserveState: true,
    });
}

const kataKunciPencarian = computed(() => search.value.trim().toLowerCase());

const soalTampil = computed(() => {
    const daftarSoal = props.soal.data ?? [];

    if (!kataKunciPencarian.value) return daftarSoal;

    return daftarSoal.filter((question) =>
        [question.teks_soal, stripHtml(question.materi_soal?.judul)]
            .filter(Boolean)
            .some((teks) => String(teks).toLowerCase().includes(kataKunciPencarian.value)),
    );
});

const sedangMencari = computed(() => kataKunciPencarian.value !== "");

const semuaSoalTampilTerpilih = computed(() => (
    soalTampil.value.length > 0
    && soalTampil.value.every((question) => soalTerpilih.value.includes(question.id))
));

const urutanSectionMap = computed(() => {
    const map = new Map();

    props.opsiSection.forEach((section, index) => {
        const urutan = Number(section.urutan);

        map.set(String(section.value), Number.isFinite(urutan) ? urutan : index + 1);
    });

    return map;
});

function bandingkanPart(kiri, kanan) {
    const urutanKiri = Number(kiri.partSoal?.urutan ?? 999999);
    const urutanKanan = Number(kanan.partSoal?.urutan ?? 999999);

    if (urutanKiri !== urutanKanan) return urutanKiri - urutanKanan;

    return String(kiri.partSoal?.id ?? '').localeCompare(String(kanan.partSoal?.id ?? ''));
}

function waktuSoal(question) {
    const waktu = Date.parse(question.created_at ?? '');

    return Number.isFinite(waktu) ? waktu : 0;
}

function bandingkanSoal(kiri, kanan) {
    const waktu = waktuSoal(kiri) - waktuSoal(kanan);

    if (waktu !== 0) return waktu;

    const urutanKiri = Number(kiri.urutan ?? 999999);
    const urutanKanan = Number(kanan.urutan ?? 999999);

    if (urutanKiri !== urutanKanan) return urutanKiri - urutanKanan;

    return String(kiri.id).localeCompare(String(kanan.id));
}

function waktuTerbaruKelompok(group) {
    return group.soal.reduce(
        (terbaru, question) => Math.max(terbaru, waktuSoal(question)),
        0,
    );
}

function bandingkanKelompok(kiri, kanan) {
    const waktu = waktuTerbaruKelompok(kiri) - waktuTerbaruKelompok(kanan);

    if (waktu !== 0) return waktu;

    const urutanKiri = Number(kiri.soal[kiri.soal.length - 1]?.urutan ?? 0);
    const urutanKanan = Number(kanan.soal[kanan.soal.length - 1]?.urutan ?? 0);

    if (urutanKiri !== urutanKanan) return urutanKiri - urutanKanan;

    const urutanMateriKiri = Number(kiri.materiSoal?.urutan ?? 999999);
    const urutanMateriKanan = Number(kanan.materiSoal?.urutan ?? 999999);

    if (urutanMateriKiri !== urutanMateriKanan) return urutanMateriKiri - urutanMateriKanan;

    const idKiri = String(kiri.materiSoal?.id ?? 'standalone');
    const idKanan = String(kanan.materiSoal?.id ?? 'standalone');

    return idKiri.localeCompare(idKanan);
}

const kelompokSoalPerSection = computed(() => {
    const sectionMap = new Map();

    for (const q of soalTampil.value) {
        const sid = q.section_id || "none";
        if (!sectionMap.has(sid)) {
            sectionMap.set(sid, { section_id: sid, partSoal: new Map() });
        }
        const bucket = sectionMap.get(sid);

        const pid = q.part_soal_id || "none";
        if (!bucket.partSoal.has(pid)) {
            bucket.partSoal.set(pid, {
                partSoal: q.part_soal || null,
                materiSoalGroups: new Map(),
            });
        }
        const partSoalBucket = bucket.partSoal.get(pid);
        const kunciKelompok = q.materi_soal
            ? String(q.materi_soal_id || q.materi_soal.id)
            : '__standalone__';

        if (!partSoalBucket.materiSoalGroups.has(kunciKelompok)) {
            partSoalBucket.materiSoalGroups.set(kunciKelompok, {
                materiSoal: q.materi_soal || null,
                soal: [],
            });
        }
        partSoalBucket.materiSoalGroups.get(kunciKelompok).soal.push(q);
    }

    const kelompok = Array.from(sectionMap.values())
        .map((s) => ({
            section_id: s.section_id,
            label: namaSectionDariId(s.section_id),
            partSoal: Array.from(s.partSoal.values())
                .map((p) => ({
                    partSoal: p.partSoal,
                    groups: Array.from(p.materiSoalGroups.values())
                        .map((group) => ({
                            ...group,
                            soal: [...group.soal].sort(bandingkanSoal),
                        }))
                        .sort(bandingkanKelompok),
                }))
                .sort(bandingkanPart),
        }))
        .sort((a, b) => {
            const urutanKiri = urutanSectionMap.value.get(a.section_id) ?? 999999;
            const urutanKanan = urutanSectionMap.value.get(b.section_id) ?? 999999;

            if (urutanKiri !== urutanKanan) return urutanKiri - urutanKanan;

            return a.label.localeCompare(b.label, 'id');
        });

    let nomorBerikutnya = Number(props.nomorSoalSebelum ?? 0)
        + (Number(props.soal?.from ?? 1) || 1);

    for (const section of kelompok) {
        for (const part of section.partSoal) {
            part.groups = part.groups.map((group) => ({
                ...group,
                soal: group.soal.map((question) => ({
                    ...question,
                    nomor: nomorBerikutnya++,
                })),
            }));
        }
    }

    return kelompok;
});

function applyFilters() {
    const p = {};
    if (programTesTerpilihId.value) p.program_tes_id = programTesTerpilihId.value;
    if (sectionTerpilih.value) p.section = sectionTerpilih.value;
    if (bankSoalTerpilihId.value) p.bank_soal_id = bankSoalTerpilihId.value;
    if (partSoalTerpilihId.value) p.part_soal_id = partSoalTerpilihId.value;
    router.get(route("pustaka-soal.daftar"), p, { preserveState: true });
}

async function deleteQuestion(id, text) {
    if (bankIsLocked.value || !canDeleteSoal.value) return;

    if (!(await confirm.confirm(`Hapus soal: "${text.substring(0, 50)}..."?`)))
        return;
    router.delete(route("pustaka-soal.hapus", id), {
        preserveScroll: true,
    });
}

function toggleSoalTerpilih(id) {
    if (bankIsLocked.value || !canBulkDeleteSoal.value) return;

    if (soalTerpilih.value.includes(id)) {
        soalTerpilih.value = soalTerpilih.value.filter((soalId) => soalId !== id);
        return;
    }

    soalTerpilih.value = [...soalTerpilih.value, id];
}

function bersihkanPilihanSoal() {
    soalTerpilih.value = [];
}

function togglePilihSemuaSoal() {
    if (bankIsLocked.value || !canBulkDeleteSoal.value) return;

    if (semuaSoalTampilTerpilih.value) {
        bersihkanPilihanSoal();
        return;
    }

    soalTerpilih.value = soalTampil.value
        .filter((question) => !Number(question.part_ujian_count || 0))
        .map((question) => question.id);
}

async function hapusSoalTerpilih() {
    if (bankIsLocked.value || !canBulkDeleteSoal.value || soalTerpilih.value.length === 0) return;

    if (!(await confirm.confirm(`Hapus ${soalTerpilih.value.length} soal terpilih?`))) {
        return;
    }

    router.delete(route("pustaka-soal.hapus-massal"), {
        data: {
            bank_soal_id: bankSoalTerpilihId.value,
            soal_ids: soalTerpilih.value,
        },
        preserveScroll: true,
        onSuccess: bersihkanPilihanSoal,
    });
}

watch(() => props.soal, bersihkanPilihanSoal);
watch(search, bersihkanPilihanSoal);

</script>

<template>
    <Head title="Bank Soal" />
    <TataLetakDasbor
        :title="bankSoalTerpilih?.nama || 'Bank Soal'"
        subtitle="Kelola soal dan materi per bank soal"
        :back-href="pageBackUrl"
    >
        <template #breadcrumb-actions>
            <UserGuide
                title="Panduan Bank Soal"
                :steps="[
                    { judul: 'Pilih Program Tes', desc: 'Buka program tes untuk melihat bank soal yang tersedia.' },
                    { judul: 'Pilih Bank Soal', desc: 'Buka bank soal untuk menampilkan daftar soal.' },
                    { judul: 'Kelola & Filter Soal', desc: 'Gunakan filter Section dan Part Soal untuk menemukan soal.' },
                ]"
                :rules="[
                    'Soal dikelompokkan per section → part soal → materi soal.',
                ]"
            />
        </template>

        <template #header-actions>
            <BaseButton
                v-if="bankSoalTerpilih && canViewKunciJawaban"
                type="button"
                variant="secondary"
                size="sm"
                @click="showKunciJawaban = true"
            >
                <IconKey :size="16" />
                Kunci Jawaban
            </BaseButton>
        </template>

        <template v-if="!bankSoalTerpilihId">
            <RingkasanProgramTesPustaka
                v-if="!programTesTerpilihId"
                :ringkasan-program-tes="ringkasanProgramTes"
                :detail-url="programTesUrl"
            />
            <RingkasanBankSoalPustaka
                v-else
                :ringkasan-bank-soal="ringkasanBankSoal"
                :detail-url="bankSoalUrl"
            />
        </template>

        <template v-else>
            <BaseCard
                v-if="materiYatim.length"
                :padding="false"
                class="mb-4 overflow-hidden"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant/30 px-5 py-3.5">
                    <div class="min-w-0">
                        <h2 class="text-title-md font-semibold text-text-heading">Materi tanpa soal</h2>
                        <p class="mt-0.5 text-label-md text-text-muted">
                            {{ materiYatim.length }} materi tidak dipakai soal. Hapus materi ini agar bank soal bisa dihapus.
                        </p>
                    </div>
                </div>

                <ul class="divide-y divide-outline-variant/20">
                    <li
                        v-for="materi in materiYatim"
                        :key="materi.id"
                        class="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-body-md font-medium text-text-heading">
                                {{ stripHtml(materi.judul) }}
                            </p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-label-md text-text-muted">
                                <span>{{ materiSoalTypeLabel(materi) }}</span>
                                <span aria-hidden="true">·</span>
                                <span>0 soal</span>
                            </div>
                        </div>

                        <div v-if="canEditMateri || canDeleteMateri" class="flex shrink-0 items-center gap-1">
                            <BaseButton
                                v-if="canEditMateri"
                                variant="secondary"
                                size="sm"
                                :disabled="bankIsLocked && !isSuperadmin"
                                @click="startEditPassage(materi)"
                            >
                                Ubah
                            </BaseButton>
                            <BaseButton
                                v-if="canDeleteMateri"
                                variant="danger"
                                size="sm"
                                :disabled="bankIsLocked"
                                @click="deletePassage(materi)"
                            >
                                <IconTrash :size="14" />
                                Hapus
                            </BaseButton>
                        </div>
                    </li>
                </ul>
            </BaseCard>

            <div class="relative mb-6">
                <div
                    v-if="tabsSection.length"
                    class="flex min-w-0 items-end gap-1"
                >
                    <div class="min-w-0 flex-1">
                        <BaseTabsChrome
                            :model-value="sectionTerpilih"
                            :items="tabsSection"
                            aria-label="Filter section soal"
                            class="relative z-10 -mb-px px-5"
                            @update:model-value="onSectionChange"
                        />
                    </div>
                </div>

                <BaseCard :padding="false" class="border-t-0! overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant/30 px-5 py-3">
                        <div v-if="tabsPartSoal.length" class="inline-flex min-w-0 max-w-full items-center gap-1">
                            <BaseTabs
                                :model-value="partSoalTerpilihId"
                                :items="tabsPartSoal"
                                aria-label="Filter part soal"
                                class="min-w-0 max-w-full"
                                @update:model-value="onPartSoalChange"
                            />
                        </div>

                        <div class="ml-auto flex w-full flex-wrap items-center justify-end gap-2 sm:w-auto">
                            <div class="relative w-full sm:w-64">
                                <IconSearch
                                    :size="16"
                                    class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-muted"
                                />
                                <input
                                    v-model="search"
                                    type="text"
                                    class="h-9 w-full rounded-full border border-surface-container-high bg-surface-container-lowest pl-9 pr-9 text-body-md text-text-body placeholder:text-text-muted focus:border-secondary focus:outline-none"
                                    placeholder="Cari soal atau materi..."
                                    aria-label="Cari soal pada part aktif"
                                />
                                <button
                                    v-if="search"
                                    type="button"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full p-1 text-text-muted transition-colors hover:bg-surface-container-low hover:text-text-heading font-semibold"
                                    aria-label="Hapus pencarian"
                                    @click="search = ''"
                                >
                                    <IconX :size="14" />
                                </button>
                            </div>
                            <BaseButton
                                v-if="!bankIsLocked && canBulkDeleteSoal && soalTampil.length"
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="togglePilihSemuaSoal"
                            >
                                {{ semuaSoalTampilTerpilih ? 'Batal pilih' : 'Pilih semua di halaman' }}
                            </BaseButton>
                            <BaseTambahData
                                :href="canCreateSoal ? route('pustaka-soal.tambah', createParams) : null"
                                :disabled="!canCreateSoal"
                                label="Tambah Soal Baru"
                            />
                        </div>
                    </div>

                    <div
                        v-if="soalTerpilih.length && canBulkDeleteSoal"
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-outline-variant/30 bg-error-container/20 px-5 py-2.5"
                    >
                        <span class="text-label-md font-medium text-text-heading">
                            {{ soalTerpilih.length }} soal dipilih
                        </span>
                        <div class="flex items-center gap-2">
                            <BaseButton
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="bersihkanPilihanSoal"
                            >
                                Batal
                            </BaseButton>
                            <BaseButton
                                type="button"
                                variant="danger"
                                size="sm"
                                @click="hapusSoalTerpilih"
                            >
                                <IconTrash :size="16" />
                                Hapus terpilih
                            </BaseButton>
                        </div>
                    </div>

                    <EmptyState
                        v-if="soal.data?.length === 0"
                        :icon="IconBook"
                        title="Tidak ada soal ditemukan."
                        class="rounded-none! border-0! shadow-none!"
                    />

                    <EmptyState
                        v-else-if="sedangMencari && soalTampil.length === 0"
                        :icon="IconSearch"
                        title="Tidak ada soal yang cocok dengan pencarian."
                        description="Coba kata kunci lain atau hapus pencarian."
                        class="rounded-none! border-0! shadow-none!"
                    />

                    <KelompokSoalPustaka
                        v-else
                        :kelompok-soal="kelompokSoalPerSection"
                        :toggle-materi-soal-fn="togglePassage"
                        :materi-soal-type-label-fn="materiSoalTypeLabel"
                        :is-materi-soal-expanded-fn="isPassageExpanded"
                        :bank-locked="bankIsLocked"
                        :boleh-edit-terkunci="isSuperadmin"
                        :selected-soal-ids="soalTerpilih"
                        :can-add-soal="canQuickAddSoal"
                        :can-edit-soal="canUpdateSoal"
                        :can-delete-soal="canDeleteSoal"
                        :can-edit-materi="canEditMateri"
                        :can-delete-materi="canDeleteMateri"
                        :can-select-soal="canBulkDeleteSoal"
                        attached
                        @start-edit="startEditPassage"
                        @add-soal="openQuickAdd"
                        @soal-edit="startEditSoal"
                        @soal-delete="deleteQuestion"
                        @toggle-soal-select="toggleSoalTerpilih"
                        @delete-materi-soal="deletePassage"
                    />
                </BaseCard>
            </div>

            <KunciJawabanModal
                :show="showKunciJawaban"
                :bank-soal="bankSoalTerpilih"
                @close="showKunciJawaban = false"
            />

            <TambahSoalMateriModal
                v-if="addingPassageId && !bankIsLocked && canQuickAddSoal"
                :show="Boolean(addingPassageId) && !bankIsLocked && canQuickAddSoal"
                :form="quickQuestionForm"
                :quick-is-audio="quickIsAudio"
                :option-keys="optionKeys"
                @close="closeQuickAdd"
                @submit="saveQuickQuestion"
            />

            <EditMateriSoalModal
                v-if="editingMateriSoal && bolehUbahKontenTerkunci && canEditMateri"
                :show="Boolean(editingMateriSoal) && bolehUbahKontenTerkunci && canEditMateri"
                :materi-soal="editingMateriSoal"
                :form="materiSoalForm"
                :policy="editingMateriPolicy"
                :can-delete-media="canDeleteMedia"
                @close="cancelEditPassage"
                @submit="savePassage"
                @remove-media="(jenisMedia) => removePassageMedia(editingMateriSoal, jenisMedia)"
            />

            <EditSoalModal
                v-if="editingSoal && bolehUbahKontenTerkunci && canUpdateSoal"
                :show="Boolean(editingSoal) && bolehUbahKontenTerkunci && canUpdateSoal"
                :soal="editingSoal"
                :form="editSoalForm"
                :kebijakan-materi-soal="kebijakanMateriSoal"
                @close="cancelEditSoal"
                @submit="saveEditSoal"
            />

            <Pagination
                :links="soal.links"
                :total="soal.total"
                :per-page="soal.per_page"
            />
            <UploadProgressBar
                :show="showUploadProgress"
                :label="uploadLabel"
                :media-type="mediaType"
                :progress="uploadPercentage"
            />

         </template>
    </TataLetakDasbor>
</template>
