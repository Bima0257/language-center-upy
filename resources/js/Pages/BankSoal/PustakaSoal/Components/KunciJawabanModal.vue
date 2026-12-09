<script setup>
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import { IconKey, IconSearch, IconX } from '@tabler/icons-vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    bankSoal: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const loading = ref(false);
const error = ref(null);
const daftar = ref([]);
const search = ref('');
let requestId = 0;

const bankSoalId = computed(() => props.bankSoal?.id ?? null);

async function muat() {
    if (!bankSoalId.value) {
        loading.value = false;
        error.value = 'Bank soal tidak ditemukan.';
        daftar.value = [];

        return;
    }

    const id = ++requestId;
    loading.value = true;
    error.value = null;
    daftar.value = [];

    try {
        const { data } = await axios.get(route('pustaka-soal.kunci-jawaban'), {
            params: { bank_soal_id: bankSoalId.value },
            headers: { Accept: 'application/json' },
        });

        if (id !== requestId) return;

        daftar.value = (data.soal ?? []).map((item) => ({
            ...item,
            teks_ringkas: teksBersih(item.teks_soal),
        }));
    } catch {
        if (id !== requestId) return;

        error.value = 'Gagal memuat daftar kunci jawaban.';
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
    daftar.value = [];
    search.value = '';
}

watch(
    [() => props.show, bankSoalId],
    ([show]) => {
        if (show) {
            search.value = '';
            muat();
            return;
        }

        reset();
    },
    { immediate: true },
);

function teksBersih(html) {
    const div = document.createElement('div');
    div.innerHTML = html || '';

    return div.textContent || '';
}

const filtered = computed(() => {
    const kataKunci = search.value.trim().toLowerCase();

    if (!kataKunci) return daftar.value;

    return daftar.value.filter((item) => [item.teks_ringkas, item.section_nama, item.part_nama]
        .filter(Boolean)
        .some((teks) => String(teks).toLowerCase().includes(kataKunci)));
});

const groups = computed(() => {
    const petaSection = new Map();

    for (const item of filtered.value) {
        const kunci = item.section_id || 'none';

        if (!petaSection.has(kunci)) {
            petaSection.set(kunci, {
                key: kunci,
                nama: item.section_nama || 'Section',
                soal: [],
            });
        }

        petaSection.get(kunci).soal.push(item);
    }

    return Array.from(petaSection.values());
});
</script>

<template>
    <BaseModal
        :show="show"
        max-width="4xl"
        aria-labelledby="kunci-jawaban-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start justify-between gap-4 px-6 py-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <BaseIconBadge :size="40">
                            <IconKey :size="20" />
                        </BaseIconBadge>
                        <div class="min-w-0">
                            <h2 id="kunci-jawaban-title" class="text-title-lg font-semibold text-text-heading">
                                Kunci Jawaban
                            </h2>
                            <p class="mt-1 truncate text-label-md text-text-muted">
                                {{ bankSoal?.nama || 'Bank Soal' }} · {{ daftar.length }} soal
                            </p>
                        </div>
                    </div>
                    <BaseIconButton
                        :size="36"
                        aria-label="Tutup daftar kunci jawaban"
                        @click="emit('close')"
                    >
                        <IconX :size="20" />
                    </BaseIconButton>
                </div>
            </BaseModalHeader>
        </template>

        <div class="px-6 pb-6 pt-5">
            <div class="relative">
                <IconSearch
                    :size="16"
                    class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-muted"
                />
                <input
                    v-model="search"
                    type="text"
                    class="h-10 w-full rounded-full border border-surface-container-high bg-surface-container-lowest pl-9 pr-9 text-body-md text-text-body placeholder:text-text-muted focus:border-secondary focus:outline-none"
                    placeholder="Cari soal, section, atau part..."
                    aria-label="Cari kunci jawaban"
                />
                <button
                    v-if="search"
                    type="button"
                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full p-1 text-text-muted transition-colors hover:bg-surface-container-low hover:text-text-heading"
                    aria-label="Hapus pencarian"
                    @click="search = ''"
                >
                    <IconX :size="14" />
                </button>
            </div>

            <div
                v-if="loading"
                class="flex items-center justify-center gap-2 py-10 text-body-md text-text-muted"
            >
                <IconKey :size="20" class="animate-pulse" />
                Memuat kunci jawaban...
            </div>

            <div
                v-else-if="error"
                class="mt-4 rounded-2xl border border-error-red/30 bg-error-container px-4 py-3 text-body-md text-on-error-container"
            >
                <p>{{ error }}</p>
                <BaseButton
                    variant="secondary"
                    size="sm"
                    type="button"
                    class="mt-3"
                    @click="muat"
                >
                    Coba lagi
                </BaseButton>
            </div>

            <div
                v-else-if="daftar.length === 0"
                class="flex flex-col items-center py-10 text-center"
            >
                <IconKey :size="36" class="text-text-muted" />
                <p class="mt-2 text-body-md text-text-muted">
                    Belum ada soal pada bank ini.
                </p>
            </div>

            <div
                v-else-if="filtered.length === 0"
                class="flex flex-col items-center py-10 text-center"
            >
                <IconSearch :size="36" class="text-text-muted" />
                <p class="mt-2 text-body-md text-text-muted">
                    Tidak ada soal yang cocok dengan pencarian.
                </p>
            </div>

            <div v-else class="mt-4 max-h-[60vh] space-y-5 overflow-y-auto overscroll-y-contain pr-1">
                <section
                    v-for="group in groups"
                    :key="group.key"
                    class="overflow-hidden rounded-2xl border border-outline-variant/40"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-outline-variant/40 bg-surface-container-low px-4 py-2.5">
                        <p class="truncate text-label-md font-semibold text-text-heading">
                            {{ group.nama }}
                        </p>
                        <span class="shrink-0 text-label-md text-text-muted">
                            {{ group.soal.length }} soal
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[520px] text-left">
                            <thead>
                                <tr class="border-b border-outline-variant/30">
                                    <th class="w-12 px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                        No
                                    </th>
                                    <th class="px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                        Part
                                    </th>
                                    <th class="px-4 py-2.5 text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                        Soal
                                    </th>
                                    <th class="w-20 px-4 py-2.5 text-center text-label-md font-semibold uppercase tracking-wider text-text-muted">
                                        Kunci
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30">
                                <tr
                                    v-for="item in group.soal"
                                    :key="item.id"
                                    class="transition-colors hover:bg-surface-container-low/50"
                                >
                                    <td class="px-4 py-3 text-label-md font-medium tabular-nums text-text-muted">
                                        {{ item.nomor }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-label-md text-text-body">
                                        {{ item.part_nama }}
                                    </td>
                                    <td class="px-4 py-3 text-body-md text-text-body">
                                        <span class="line-clamp-2">
                                            {{ item.teks_ringkas || '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-primary text-label-md font-bold text-on-primary">
                                            {{ item.kunci_jawaban || '-' }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <template #footer>
            <BaseModalFooter>
                <div class="flex items-center justify-between gap-3 px-6 py-3">
                    <span class="text-label-md text-text-muted">
                        {{ filtered.length }} dari {{ daftar.length }} soal
                    </span>
                    <BaseButton size="sm" type="button" @click="emit('close')">
                        Tutup
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
