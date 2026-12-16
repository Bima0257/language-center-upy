<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import BaseAvatar from "@/Components/Base/BaseAvatar.vue";
import { FOTO_PROFIL_DEFAULT, fotoProfilUrl } from "@/constants/profil";

const props = defineProps({
    user: { type: Object, required: true },
    collapsed: { type: Boolean, default: false },
});

const cardTitle = computed(() => `${props.user.name} — ${props.user.email}`);
</script>

<template>
    <Link
        :href="route('profile.edit')"
        class="group mt-4 block w-full shrink-0 rounded-xl border border-on-primary-container/10 bg-on-primary-container/10 transition-colors hover:bg-on-primary-container/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/70"
        :class="collapsed ? 'p-2' : 'p-3'"
        :title="cardTitle"
        :aria-label="collapsed ? cardTitle : undefined"
    >
        <div
            class="flex min-w-0 items-center"
            :class="collapsed ? 'justify-center' : 'gap-3'"
        >
            <BaseAvatar
                variant="neutral"
                :src="fotoProfilUrl(user.foto)"
                :fallback-src="FOTO_PROFIL_DEFAULT"
                :name="user.name"
                :size="collapsed ? 36 : 40"
                class="border border-on-primary-container/20"
            />

            <div v-if="!collapsed" class="min-w-0 flex-1">
                <p class="truncate text-body-md font-semibold text-sidebar-text">
                    {{ user.name }}
                </p>
                <p class="truncate text-label-md text-sidebar-text-muted">
                    {{ user.email }}
                </p>
            </div>
        </div>
    </Link>
</template>
