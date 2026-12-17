<script setup>
import { Head, usePage } from "@inertiajs/vue3";
import { computed, h } from "vue";
import {
    IconInfoCircle,
    IconPlayerPlay,
} from "@tabler/icons-vue";
import TataLetakDasbor from "@/Layouts/TataLetakDasbor.vue";
import AppDataTable from "@/Components/Ui/AppDataTable.vue";
import BaseBadge from "@/Components/Base/BaseBadge.vue";
import BaseButton from "@/Components/Base/BaseButton.vue";
import BaseCard from "@/Components/Base/BaseCard.vue";

const props = defineProps({
    ujian: { type: Array, default: () => [] },
});

const page = usePage();
const canStart = computed(() =>
    (page.props.auth?.permissions || []).includes("admin.demo-ujian.mulai"),
);

function totalSoal(item) {
    return Number(item.total_soal || 0);
}

function modeLabel(mode) {
    return mode === "tryout" ? "Tryout" : "Official Examination";
}

function modeVariant(mode) {
    return mode === "tryout" ? "pastel-blue" : "pastel";
}

const columns = [
    {
        accessorKey: "judul",
        header: "Examination Title",
        meta: { cellClass: "font-medium text-text-heading" },
        cell: (info) => info.getValue() || "-",
    },
    {
        id: "program_tes",
        header: "Test Program",
        accessorFn: (row) => row.program_tes?.nama || "-",
    },
    {
        accessorKey: "mode",
        header: "Mode",
        cell: (info) =>
            h(
                BaseBadge,
                { variant: modeVariant(info.getValue()) },
                () => modeLabel(info.getValue()),
            ),
    },
    {
        accessorKey: "durasi_menit",
        header: "Duration",
        cell: (info) => `${info.getValue() ?? 0} minutes`,
    },
    {
        accessorKey: "part_ujian_count",
        header: "Part",
        cell: (info) => info.getValue() ?? 0,
    },
    {
        accessorKey: "total_soal",
        header: "Total Questions",
        cell: (info) => totalSoal(info.row.original),
    },
    {
        accessorKey: "aktif",
        header: "Status",
        cell: (info) =>
            h(
                BaseBadge,
                { variant: info.getValue() ? "success" : "neutral" },
                () => (info.getValue() ? "Active" : "Inactive"),
            ),
    },
    {
        id: "actions",
        header: "Actions",
        meta: { align: "center" },
        cell: (info) => {
            const row = info.row.original;
            const bisaDemo = totalSoal(row) > 0;

            if (!canStart.value) {
                return h("span", { class: "text-text-muted" }, "-");
            }

            return h(
                BaseButton,
                {
                    href: bisaDemo
                        ? route("admin.demo-ujian.mulai", row.id)
                        : null,
                    size: "sm",
                    variant: bisaDemo ? "primary" : "secondary",
                    disabled: !bisaDemo,
                },
                () =>
                    bisaDemo
                        ? h("span", { class: "inline-flex items-center gap-1.5" }, [
                            h(IconPlayerPlay, { size: 16 }),
                            h("span", null, "Start Demo"),
                        ])
                        : "No questions available",
            );
        },
    },
];
</script>

<template>
    <Head title="Exam Demo" />
    <TataLetakDasbor
        title="Exam Demo"
        subtitle="Explore the examination workflow and view your score without saving answers."
    >
        <BaseCard padding="p-5" class="mb-6">
            <div class="flex items-start gap-3">
                <BaseIconBadge :size="40">
                    <IconInfoCircle :size="20" />
                </BaseIconBadge>
                <div class="min-w-0">
                    <p class="text-title-lg font-semibold text-text-heading">
                        Demo Mode
                    </p>
                    <p class="mt-1 text-body-md text-text-muted">
                        The demo uses questions from the selected examination.
                        Answers and the summary are stored only temporarily in
                        browser memory while this page is open and are not saved
                        to the database. The score is calculated when the demo
                        is completed without creating a session or storing
                        answers.
                    </p>
                </div>
            </div>
        </BaseCard>

        <AppDataTable
            table-key="admin-demo-ujian"
            :data="props.ujian"
            :columns="columns"
            title="Demo Examination List"
            searchable
            search-placeholder="Search examinations or test programs..."
            empty-message="No examinations are available for demonstration."
        />
    </TataLetakDasbor>
</template>
