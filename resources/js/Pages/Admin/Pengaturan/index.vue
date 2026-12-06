<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import { computed, ref } from 'vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
    groups: { type: Array, default: () => [] },
});

const groupLabels = {
    certificate: 'Sertifikat',
};

const groupDescriptions = {
    certificate: 'Pengaturan sertifikat',
};

const settingLabels = {
    certificate_validity_days: 'Masa Berlaku Sertifikat (hari)',
    certificate_number_format: 'Format Nomor Sertifikat',
};

const settingDescriptions = {
    certificate_validity_days: 'Jumlah hari sertifikat berlaku sejak diterbitkan. Contoh: 365 untuk satu tahun.',
    certificate_number_format: 'Gunakan placeholder {nomor}, {program}, {kode_program}, {tahun}, {bulan}, dan {bulan_romawi}. Wajib memuat {nomor} dan {tahun}.',
};

function settingLabel(key) {
    return settingLabels[key] || key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
}

function buildForms() {
    const forms = {};
    for (const group of props.groups) {
        const items = props.settings[group] || [];
        forms[group] = useForm({
            nilai: items.map(s => ({ kunci: s.key, nilai: s.value })),
        });
    }
    return forms;
}

const page = usePage();
const canUpdate = computed(() => (page.props.auth?.permissions || []).includes('admin.pengaturan.perbarui'));

const forms = buildForms();
const activeGroup = ref(props.groups[0] || 'general');

function saveGroup(group) {
    forms[group].patch(route('admin.pengaturan.perbarui'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Pengaturan" />
    <TataLetakDasbor title="Pengaturan" subtitle="Konfigurasi penerbitan sertifikat">
        <div class="flex flex-col md:flex-row gap-6">
            <div class="w-full md:w-56 shrink-0">
                <nav class="space-y-1">
                    <button
                        v-for="group in groups"
                        :key="group"
                        @click="activeGroup = group"
                        class="w-full text-left px-4 py-3 rounded-2xl text-label-md font-semibold transition-colors"
                        :class="activeGroup === group ? 'bg-primary-container text-on-primary-container' : 'text-text-body hover:bg-surface-container-low'"
                    >
                        {{ groupLabels[group] || group }}
                    </button>
                </nav>
            </div>

            <div class="flex-1">
                <BaseCard v-for="group in groups" :key="group" v-show="activeGroup === group">
                    <h2 class="text-title-lg font-bold text-text-heading mb-1">{{ groupLabels[group] || group }}</h2>
                    <p class="text-text-muted text-body-md mb-6">{{ groupDescriptions[group] || '' }}</p>

                    <form @submit.prevent="saveGroup(group)" class="space-y-4">
                        <BaseFormGrid>
                            <div v-for="item in (forms[group].nilai || [])" :key="item.kunci">
                                <label class="text-label-md font-medium text-text-heading block mb-1.5">
                                    {{ settingLabel(item.kunci) }}
                                </label>
                                <input
                                    type="text"
                                    v-model="item.nilai"
                                    :disabled="!canUpdate"
                                    class="w-full px-4 py-3.5 bg-surface-container-lowest border border-outline-variant rounded-2xl text-body-md focus:outline-none focus:border-secondary disabled:cursor-not-allowed disabled:opacity-70"
                                />
                                <p
                                    v-if="settingDescriptions[item.kunci]"
                                    class="mt-1.5 text-xs leading-snug text-text-muted"
                                >
                                    {{ settingDescriptions[item.kunci] }}
                                </p>
                            </div>
                            <p v-if="forms[group].errors.nilai" class="text-xs text-error-red sm:col-span-2">
                                {{ forms[group].errors.nilai }}
                            </p>
                            <div v-if="canUpdate" class="flex justify-end pt-2 sm:col-span-2">
                                <BaseButton type="submit" :disabled="forms[group].processing" size="lg">
                                    {{ forms[group].processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                                </BaseButton>
                            </div>
                        </BaseFormGrid>
                    </form>
                </BaseCard>
            </div>
        </div>
    </TataLetakDasbor>
</template>
