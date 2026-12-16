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
    <div class="mb-6 grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-4">
        <Link
            :href="usersHref"
            class="min-w-0 rounded-2xl border border-outline-variant/30 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99] sm:p-5"
        >
            <IconUsers class="mx-auto mb-1 text-secondary" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-text-heading sm:text-headline-md">{{ statistikSistem.totalPengguna }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Total Pengguna</p>
        </Link>

        <Link
            :href="activeUsersHref"
            class="min-w-0 rounded-2xl border border-outline-variant/30 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99] sm:p-5"
        >
            <IconUserCheck class="mx-auto mb-1 text-success" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-text-heading sm:text-headline-md">{{ statistikSistem.penggunaAktif }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Pengguna Aktif</p>
        </Link>

        <Link
            :href="rolesHref"
            class="min-w-0 rounded-2xl border border-outline-variant/30 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99] sm:p-5"
        >
            <IconShieldCheck class="mx-auto mb-1 text-primary" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-text-heading sm:text-headline-md">{{ statistikSistem.totalRole }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Total Role</p>
        </Link>

        <Link
            :href="activityHref"
            class="min-w-0 rounded-2xl border border-outline-variant/30 bg-surface-white p-3.5 text-center shadow-soft transition-all hover:border-secondary active:scale-[0.99] sm:p-5"
        >
            <IconHistory class="mx-auto mb-1 text-info" :size="24" stroke="1.5" />
            <p class="text-title-lg font-bold text-text-heading sm:text-headline-md">{{ statistikSistem.aktivitasMingguIni }}</p>
            <p class="break-words text-[11px] leading-snug text-text-muted sm:text-label-md">Aktivitas 7 Hari</p>
        </Link>
    </div>
</template>
