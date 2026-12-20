<script setup>
import { IconBook } from '@tabler/icons-vue';
import KartuKelompokMateriSoal from './KartuKelompokMateriSoal.vue';
import TabelSoal from './TabelSoal.vue';

defineProps({
    kelompokSoal: { type: Array, default: () => [] },
    toggleMateriSoalFn: { type: Function, default: () => {} },
    materiSoalTypeLabelFn: { type: Function, default: () => 'Teks' },
    isMateriSoalExpandedFn: { type: Function, default: () => false },
    attached: { type: Boolean, default: false },
    bankLocked: { type: Boolean, default: false },
    bolehEditTerkunci: { type: Boolean, default: false },
    selectedSoalIds: { type: Array, default: () => [] },
    canAddSoal: { type: Boolean, default: false },
    canEditSoal: { type: Boolean, default: false },
    canDeleteSoal: { type: Boolean, default: false },
    canEditMateri: { type: Boolean, default: false },
    canDeleteMateri: { type: Boolean, default: false },
    canSelectSoal: { type: Boolean, default: false },
});

defineEmits([
    'start-edit',
    'add-soal',
    'soal-edit',
    'soal-delete',
    'toggle-soal-select',
    'delete-materi-soal',
]);

</script>

<template>
    <div class="space-y-8">
        <template
            v-for="kelompokSection in kelompokSoal"
            :key="kelompokSection.section_id || 'no-section'"
        >
            <div class="space-y-6">
                <template
                    v-for="kelompokPartSoal in kelompokSection.partSoal"
                    :key="kelompokPartSoal.partSoal?.id || 'no-partSoal'"
                >
                    <div class="space-y-4">
                        <template
                            v-for="group in kelompokPartSoal.groups"
                            :key="group.materiSoal?.id || `standalone-${kelompokPartSoal.partSoal?.id || 'none'}`"
                        >
                            <KartuKelompokMateriSoal
                                v-if="group.materiSoal"
                                :group="group"
                                :toggle-materi-soal-fn="toggleMateriSoalFn"
                                :materi-soal-type-label-fn="materiSoalTypeLabelFn"
                                :is-materi-soal-expanded-fn="isMateriSoalExpandedFn"
                                :attached="attached"
                                :bank-locked="bankLocked"
                                :boleh-edit-terkunci="bolehEditTerkunci"
                                :selected-soal-ids="selectedSoalIds"
                                :can-add-soal="canAddSoal"
                                :can-edit-soal="canEditSoal"
                                :can-delete-soal="canDeleteSoal"
                                :can-edit-materi="canEditMateri"
                                :can-delete-materi="canDeleteMateri"
                                :can-select-soal="canSelectSoal"
                                @start-edit="$emit('start-edit', $event)"
                                @add-soal="$emit('add-soal', $event)"
                                @soal-edit="(...args) => $emit('soal-edit', ...args)"
                                @soal-delete="(...args) => $emit('soal-delete', ...args)"
                                @toggle-soal-select="(...args) => $emit('toggle-soal-select', ...args)"
                                @delete-materi-soal="$emit('delete-materi-soal', $event)"
                            />

                            <div v-else>
                                <div class="flex items-center gap-2 px-1 mb-3">
                                    <IconBook :size="16" class="text-text-muted" />
                                    <p class="text-label-md font-semibold text-text-muted uppercase tracking-wider">
                                        Soal Standalone
                                    </p>
                                </div>
                                <BaseCard
                                    :padding="false"
                                    class="overflow-hidden"
                                    :class="attached ? 'rounded-none border-0 shadow-none' : ''"
                                >
                                    <TabelSoal
                                        :soal="group.soal"
                                        :bank-locked="bankLocked"
                                        :boleh-edit-terkunci="bolehEditTerkunci"
                                        :selected-ids="selectedSoalIds"
                                        :can-edit="canEditSoal"
                                        :can-delete="canDeleteSoal"
                                        :can-select="canSelectSoal"
                                        @edit="(...args) => $emit('soal-edit', ...args)"
                                        @delete="(...args) => $emit('soal-delete', ...args)"
                                        @toggle-select="(...args) => $emit('toggle-soal-select', ...args)"
                                    />
                                </BaseCard>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>
