<script setup>
import { Link } from '@inertiajs/vue3';
import {
    IconHistory,
    IconShieldCheck,
    IconUserCheck,
    IconUsers,
} from '@tabler/icons-vue';

defineProps({
    statistikSistem: {
        type: Object,
        default: () => ({
            totalPengguna: 0,
            penggunaAktif: 0,
            totalRole: 0,
            aktivitasMingguIni: 0,
        }),
    },
    usersHref: { type: String, default: null },
    activeUsersHref: { type: String, default: null },
    rolesHref: { type: String, default: null },
    activityHref: { type: String, default: null },
});
</script>

<template>
    <div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <Link
            :href="usersHref"
            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-4 text-center sm:p-5 shadow-soft transition-all hover:border-secondary active:scale-[0.99]"
        >
            <IconUsers class="mx-auto mb-1 text-secondary" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold sm:text-headline-md text-text-heading">{{ statistikSistem.totalPengguna }}</p>
            <p class="text-[12px] text-text-muted sm:text-label-md">Total Pengguna</p>
        </Link>

        <Link
            :href="activeUsersHref"
            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-4 text-center sm:p-5 shadow-soft transition-all hover:border-secondary active:scale-[0.99]"
        >
            <IconUserCheck class="mx-auto mb-1 text-success" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold sm:text-headline-md text-text-heading">{{ statistikSistem.penggunaAktif }}</p>
            <p class="text-[12px] text-text-muted sm:text-label-md">Pengguna Aktif</p>
        </Link>

        <Link
            :href="rolesHref"
            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-4 text-center sm:p-5 shadow-soft transition-all hover:border-secondary active:scale-[0.99]"
        >
            <IconShieldCheck class="mx-auto mb-1 text-primary" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold sm:text-headline-md text-text-heading">{{ statistikSistem.totalRole }}</p>
            <p class="text-[12px] text-text-muted sm:text-label-md">Total Role</p>
        </Link>

        <Link
            :href="activityHref"
            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-4 text-center sm:p-5 shadow-soft transition-all hover:border-secondary active:scale-[0.99]"
        >
            <IconHistory class="mx-auto mb-1 text-info" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold sm:text-headline-md text-text-heading">{{ statistikSistem.aktivitasMingguIni }}</p>
            <p class="text-[12px] text-text-muted sm:text-label-md">Aktivitas 7 Hari</p>
        </Link>
    </div>
</template>
