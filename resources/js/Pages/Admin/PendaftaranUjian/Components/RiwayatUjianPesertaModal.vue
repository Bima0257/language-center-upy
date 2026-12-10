<script setup>
import { ref, watch } from "vue";
import axios from "axios";
import { IconHistory } from "@tabler/icons-vue";
import BaseBadge from "@/Components/Base/BaseBadge.vue";
import BaseButton from "@/Components/Base/BaseButton.vue";
import DetailModalShell from "@/Components/Ui/DetailModalShell.vue";

const props = defineProps({
    show: { type: Boolean, default: false },
    pengguna: { type: Object, default: null },
});

const emit = defineEmits(["close"]);

const loading = ref(false);
const error = ref(null);
const groups = ref([]);
let requestId = 0;

async function load() {
    if (!props.pengguna?.id) return;

    const id = ++requestId;
    loading.value = true;
    error.value = null;
    groups.value = [];

    try {
        const { data } = await axios.get(
            route("admin.pendaftaran-ujian.riwayat-peserta", props.pengguna.id),
            { headers: { Accept: "application/json" } },
        );

        if (id !== requestId) return;

        groups.value = data.groups ?? [];
    } catch {
        if (id !== requestId) return;

        error.value = "Gagal memuat riwayat ujian peserta.";
    } finally {
        if (id === requestId) {
            loading.value = false;
        }
    }
}

function reset() {
    requestId += 1;
    loading.value = false;
    error.value = null;
    groups.value = [];
}

watch(
    [() => props.show, () => props.pengguna?.id],
    ([show]) => {
        if (show) {
            load();
            return;
        }

        reset();
    },
    { immediate: true },
);

function formatDate(value) {
    return value
        ? new Date(value).toLocaleDateString("id-ID", {
            day: "numeric",
            month: "long",
            year: "numeric",
        })
        : "-";
}

function modeLabel(mode) {
    return mode === "official" ? "Ujian Resmi" : "Try Out";
}

function statusLabel(status) {
    return status === "submitted" ? "Selesai" : "Dihentikan";
}

function statusVariant(status) {
    return status === "submitted" ? "success" : "danger";
}

function scoreLabel(sesi) {
    return sesi.skor_total !== null && sesi.skor_total !== undefined
        ? `${sesi.skor_total}/${sesi.skor_total_maksimum ?? "-"}`
        : "-";
}
</script>

<template>
    <DetailModalShell
        :show="props.show"
        max-width="4xl"
        title="Riwayat Ujian Peserta"
        :subtitle="pengguna ? `${pengguna.name || '-'}${pengguna.email ? ` · ${pengguna.email}` : ''}` : ''"
        @close="emit('close')"
    >
        <div class="space-y-4">
                <div
                    v-if="loading"
                    class="flex items-center justify-center gap-2 py-10 text-body-md text-text-muted"
                >
                    <IconHistory :size="20" class="animate-pulse" />
                    Memuat riwayat ujian...
                </div>

                <div
                    v-else-if="error"
                    class="rounded-2xl border border-error-red/30 bg-error-container px-4 py-3 text-body-md text-on-error-container"
                >
                    <p>{{ error }}</p>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        type="button"
                        class="mt-3"
                        @click="load"
                    >
                        Coba lagi
                    </BaseButton>
                </div>

                <div
                    v-else-if="groups.length === 0"
                    class="flex flex-col items-center py-10 text-center"
                >
                    <IconHistory :size="36" class="text-text-muted" />
                    <p class="mt-2 text-body-md text-text-muted">
                        Belum ada riwayat ujian untuk peserta ini.
                    </p>
                </div>

                <div v-else class="space-y-4">
                    <section
                        v-for="group in groups"
                        :key="group.ujian_id || group.judul_ujian"
                        class="overflow-hidden rounded-2xl border border-outline-variant/40 bg-surface-container-lowest"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-b border-outline-variant/40 bg-surface-container-low/60 px-4 py-3"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-title-md font-semibold text-text-heading">
                                    {{ group.judul_ujian }}
                                </p>
                                <p class="truncate text-label-md text-text-muted">
                                    {{ group.program_tes || "-" }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <BaseBadge :variant="group.mode === 'official' ? 'pastel-blue' : 'pastel'">
                                    {{ modeLabel(group.mode) }}
                                </BaseBadge>
                                <BaseBadge variant="neutral">
                                    {{ group.jumlah_percobaan }} percobaan
                                </BaseBadge>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="border-b border-outline-variant/30 bg-surface-container-low/30">
                                        <th class="whitespace-nowrap px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                            Tanggal
                                        </th>
                                        <th class="whitespace-nowrap px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                            Status
                                        </th>
                                        <th class="whitespace-nowrap px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                            Skor
                                        </th>
                                        <th class="whitespace-nowrap px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                            Hasil
                                        </th>
                                        <th class="whitespace-nowrap px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                            Tingkat
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="sesi in group.sesi"
                                        :key="sesi.id"
                                        class="border-b border-outline-variant/20 last:border-0"
                                    >
                                        <td class="whitespace-nowrap px-4 py-3 text-body-md text-text-body">
                                            {{ formatDate(sesi.tanggal) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <BaseBadge :variant="statusVariant(sesi.status)">
                                                {{ statusLabel(sesi.status) }}
                                            </BaseBadge>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-body-md font-semibold text-text-heading">
                                            {{ scoreLabel(sesi) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <BaseBadge
                                                v-if="sesi.lulus !== null && sesi.lulus !== undefined"
                                                :variant="sesi.lulus ? 'success' : 'danger'"
                                            >
                                                {{ sesi.lulus ? "Lulus" : "Tidak Lulus" }}
                                            </BaseBadge>
                                            <span v-else class="text-body-md text-text-muted">-</span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-body-md text-text-body">
                                            <span class="font-semibold text-text-heading">
                                                {{ sesi.tingkat_cefr || "-" }}
                                            </span>
                                            <span v-if="sesi.label_tingkat" class="text-label-md text-text-muted">
                                                · {{ sesi.label_tingkat }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>
    </DetailModalShell>
</template>
