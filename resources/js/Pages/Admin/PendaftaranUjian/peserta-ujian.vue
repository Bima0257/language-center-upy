<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import AppTabs from '@/Components/Ui/AppTabs.vue';
import PesertaPendaftaranTable from '@/Pages/Admin/PendaftaranUjian/Components/PesertaPendaftaranTable.vue';
import { statusPendaftaranOptions } from '@/constants/statusPendaftaran';

const props = defineProps({
    ujianTerpilih: { type: Object, required: true },
    pendaftaranUjian: { type: Object, default: () => ({ data: [], links: [], total: 0, per_page: 15 }) },
    filters: { type: Object, default: () => ({}) },
});

const tabs = [
    ...statusPendaftaranOptions,
];

const activeTab = computed(() => props.filters?.status || 'pending');

const modeLabel = computed(() => (props.ujianTerpilih.mode === 'tryout' ? 'Try Out' : 'Ujian Resmi'));

const subtitle = computed(() => `${props.ujianTerpilih.program_tes?.nama || '-'} • ${modeLabel.value}`);

function switchTab(tab) {
    if (tab === activeTab.value) return;

    router.get(route('admin.pendaftaran-ujian.peserta-semua'), {
        ujian_id: props.ujianTerpilih.id,
        per_page: props.pendaftaranUjian.per_page || 15,
        ...(props.filters?.search ? { q: props.filters.search } : {}),
        f_status: tab,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <Head :title="`Peserta - ${ujianTerpilih.judul}`" />
    <TataLetakDasbor
        :title="`Peserta - ${ujianTerpilih.judul}`"
        :subtitle="subtitle"
        :back-href="route('admin.pendaftaran-ujian.peserta-semua')"
        back-label="Ringkasan Ujian"
    >
        <div>
            <AppTabs
                class="relative z-10 pl-3"
                :tabs="tabs"
                :model-value="activeTab"
                @update:model-value="switchTab"
            />

            <PesertaPendaftaranTable
                :key="activeTab"
                :pendaftaran-ujian="pendaftaranUjian"
                :ujian-id="ujianTerpilih.id"
                :filters="filters"
                :table-key="`admin-pendaftaran-ujian-peserta-ujian-${ujianTerpilih.id}-${activeTab}`"
                title="Daftar Peserta"
            />
        </div>
    </TataLetakDasbor>
</template>
