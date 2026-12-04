<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { IconCircleCheck, IconMail } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import UpdatePasswordForm from '../partials/UpdatePasswordForm.vue';

defineProps({
    mustVerifyEmail: { type: Boolean, default: false },
    status: { type: String, default: '' },
    embedded: { type: Boolean, default: false },
});

const page = usePage();

const emailTerverifikasi = computed(() => {
    const emailVerifiedAt = page.props.auth.user.email_verified_at;

    return emailVerifiedAt !== null && emailVerifiedAt !== undefined;
});
</script>

<template>
    <div class="space-y-6">
        <component :is="embedded ? 'section' : BaseCard">
            <div>
                <h2 class="text-title-lg font-semibold text-text-heading">Kata Sandi</h2>
                <p class="mt-1 text-label-md text-text-muted">
                    Perbarui kata sandi akun Anda secara berkala.
                </p>
            </div>

            <UpdatePasswordForm class="mt-4" />
        </component>

        <component
            :is="embedded ? 'section' : BaseCard"
            v-if="mustVerifyEmail"
            :class="embedded ? 'border-t border-outline-variant/40 pt-6' : ''"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-title-lg font-semibold text-text-heading">Verifikasi Email</h2>
                    <p class="mt-1 text-label-md text-text-muted">
                        Status verifikasi alamat email akun.
                    </p>
                </div>

                <BaseBadge :variant="emailTerverifikasi ? 'success' : 'warning'">
                    {{ emailTerverifikasi ? 'Terverifikasi' : 'Belum diverifikasi' }}
                </BaseBadge>
            </div>

            <div
                class="mt-4 rounded-xl p-4 text-label-md"
                :class="emailTerverifikasi
                    ? 'bg-success-container/60 text-on-success-container'
                    : 'bg-warning-container/60 text-on-warning-container'"
            >
                <div class="flex items-start gap-3">
                    <IconCircleCheck v-if="emailTerverifikasi" :size="20" class="mt-0.5 shrink-0 text-success" />
                    <IconMail v-else :size="20" class="mt-0.5 shrink-0 text-warning" />

                    <div class="min-w-0">
                        <p class="font-semibold">
                            {{ emailTerverifikasi ? 'Email sudah terverifikasi' : 'Email belum diverifikasi' }}
                        </p>
                        <p class="mt-1 break-words">
                            {{ page.props.auth.user.email }}
                        </p>

                        <template v-if="!emailTerverifikasi">
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="mt-2 inline-flex font-semibold text-secondary hover:underline"
                            >
                                Kirim Ulang Email Verifikasi
                            </Link>

                            <p
                                v-if="status === 'verification-link-sent'"
                                class="mt-2 font-medium text-success"
                                role="status"
                            >
                                Tautan verifikasi baru telah dikirim ke email Anda.
                            </p>
                        </template>
                    </div>
                </div>
            </div>
        </component>
    </div>
</template>
