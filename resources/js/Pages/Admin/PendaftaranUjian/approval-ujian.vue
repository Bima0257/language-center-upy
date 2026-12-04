<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import AppTabs from '@/Components/Ui/AppTabs.vue';
import PesertaPendaftaranTable from './Components/PesertaPendaftaranTable.vue';
import { statusPendaftaranOptions } from '@/constants/statusPendaftaran';

const props = defineProps({
    ujianTerpilih: { type: Object, required: true },
    pendaftaranUjian: { type: Object, default: () => ({ data: [], links: [], total: 0, per_page: 15 }) },
    filters: { type: Object, default: () => ({}) },
});

const tabs = statusPendaftaranOptions;

const activeTab = computed(() => props.filters?.status || 'pending');

const modeLabel = computed(() => (props.ujianTerpilih.mode === 'tryout' ? 'Try Out' : 'Ujian Resmi'));

const subtitle = computed(() => `${props.ujianTerpilih.program_tes?.nama || '-'} • ${modeLabel.value}`);

const tableTitle = computed(() => (
    activeTab.value === 'pending'
        ? 'Pendaftaran Menunggu Persetujuan'
        : 'Daftar Pendaftaran'
));

function switchTab(tab) {
    if (tab === activeTab.value) return;

    router.get(route('admin.pendaftaran-ujian.approval'), {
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
    <Head :title="`Approval - ${ujianTerpilih.judul}`" />
    <TataLetakDasbor
        :title="`Approval - ${ujianTerpilih.judul}`"
        :subtitle="subtitle"
        :back-href="route('admin.pendaftaran-ujian.approval')"
        back-label="Daftar Ujian Approval"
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
                :table-key="`admin-approval-pendaftaran-${ujianTerpilih.id}-${activeTab}`"
                :title="tableTitle"
                show-approval-actions
                empty-message="Tidak ada pendaftaran pada status ini."
            />
        </div>
    </TataLetakDasbor>
</template>
