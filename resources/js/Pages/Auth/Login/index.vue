<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { IconLock, IconMail } from '@tabler/icons-vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AuthInputField from '@/Pages/Auth/Components/AuthInputField.vue';
import AuthPageIntro from '@/Pages/Auth/Components/AuthPageIntro.vue';
import AuthShell from '@/Pages/Auth/Components/AuthShell.vue';
import AuthTurnstile from '@/Pages/Auth/Components/AuthTurnstile.vue';
import GoogleAuthButton from '@/Pages/Auth/Components/GoogleAuthButton.vue';
import { broadcastPasswordResetCompleted } from '@/Composables/useResetPasswordSync';

const props = defineProps({
    canResetPassword: Boolean,
    canUseGoogle: Boolean,
    status: String,
    resetPasswordCompleted: Boolean,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
    'cf-turnstile-response': '',
});

const siteKey = import.meta.env.VITE_TURNSTILE_SITE_KEY;

const showPassword = ref(false);
const googleLoading = ref(false);
const turnstile = ref(null);
const turnstileVerified = ref(!siteKey);
const cooldownDetik = ref(0);
let cooldownInterval = null;
let batasCooldown = 0;

const formatCooldown = computed(() => {
    const menit = String(Math.floor(cooldownDetik.value / 60)).padStart(2, '0');
    const detik = String(cooldownDetik.value % 60).padStart(2, '0');

    return `${menit}:${detik}`;
});

const labelTombolMasuk = computed(() => {
    if (form.processing) return 'Memproses...';
    if (cooldownDetik.value > 0) return `Tunggu ${formatCooldown.value}`;

    return 'Masuk';
});

function hentikanCooldown() {
    if (cooldownInterval === null) return;

    window.clearInterval(cooldownInterval);
    cooldownInterval = null;
}

function perbaruiCooldown() {
    cooldownDetik.value = Math.max(0, Math.ceil((batasCooldown - Date.now()) / 1000));

    if (cooldownDetik.value === 0) {
        hentikanCooldown();
        form.clearErrors();
    }
}

function mulaiCooldown(detik) {
    hentikanCooldown();

    cooldownDetik.value = Math.max(0, Math.ceil(Number(detik) || 0));

    if (cooldownDetik.value === 0) return;

    batasCooldown = Date.now() + cooldownDetik.value * 1000;
    cooldownInterval = window.setInterval(perbaruiCooldown, 250);
}

function resetGoogleLoading() {
    googleLoading.value = false;
}

onMounted(() => {
    if (props.resetPasswordCompleted) {
        broadcastPasswordResetCompleted();
    }

    window.addEventListener('pageshow', resetGoogleLoading);
});

onBeforeUnmount(() => {
    hentikanCooldown();
    window.removeEventListener('pageshow', resetGoogleLoading);
});

function onTurnstileVerified(token) {
    form['cf-turnstile-response'] = token;
    turnstileVerified.value = true;
}

function onTurnstileExpired() {
    form['cf-turnstile-response'] = '';
    turnstileVerified.value = false;
}

function onTurnstileError() {
    turnstileVerified.value = false;
}

const submit = () => {
    if (cooldownDetik.value > 0 || !turnstileVerified.value) return;
    if (siteKey) {
        const token = turnstile.value?.getResponse();
        if (!token) {
            turnstile.value?.reset();
            return;
        }
        form['cf-turnstile-response'] = token;
    }
    form.post(route('login'), {
        onError: (errors) => {
            const detik = Number.parseInt(errors?.auth_cooldown ?? '', 10);

            if (Number.isFinite(detik) && detik > 0) {
                mulaiCooldown(detik);
            }
        },
        onFinish: () => {
            form.reset('password');
            turnstile.value?.reset();
        },
    });
};

const handleGoogleClick = () => {
    googleLoading.value = true;
};
</script>

<template>
    <Head title="Masuk" />

    <AuthShell>
        <AuthPageIntro
            title="Masuk ke Akun Anda"
            description="Selamat datang kembali, silakan masuk untuk melanjutkan."
            spacing-class="mb-4"
        />

        <div
            v-if="status"
            class="mb-3 rounded-xl border border-success/30 bg-success-container px-4 py-3 text-label-md text-on-success-container"
            role="status"
        >
            {{ status }}
        </div>

        <form class="auth-form flex flex-col gap-3" @submit.prevent="submit">
            <div
                v-if="form.errors.auth || cooldownDetik > 0"
                class="rounded-xl border border-error-red/30 bg-error-container px-4 py-3 text-label-md text-on-error-container"
                role="alert"
            >
                <template v-if="cooldownDetik > 0">
                    Terlalu banyak percobaan. Coba lagi dalam <strong>{{ formatCooldown }}</strong>.
                </template>
                <template v-else>
                    {{ form.errors.auth }}
                </template>
            </div>

            <AuthInputField
                id="email"
                label="Email"
                v-model="form.email"
                :icon="IconMail"
                type="email"
                placeholder="nama@email.com"
                autocomplete="username"
                autofocus
                required
                :error="form.errors.email"
            />

            <AuthInputField
                id="password"
                label="Password"
                v-model="form.password"
                :icon="IconLock"
                type="password"
                placeholder="••••••••"
                autocomplete="current-password"
                required
                password-toggle
                :show-password="showPassword"
                :error="form.errors.password"
                @toggle-password="showPassword = !showPassword"
            >
                <template #labelAction>
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-secondary text-label-md font-medium hover:underline"
                    >
                        Lupa password?
                    </Link>
                </template>
            </AuthInputField>

            <BaseCheckbox v-model="form.remember" label="Ingat saya" />

            <div class="flex w-full items-center justify-center">
                <AuthTurnstile
                    id="turnstile-login"
                    ref="turnstile"
                    :site-key="siteKey"
                    action="login"
                    :error="form.errors['cf-turnstile-response']"
                    @verified="onTurnstileVerified"
                    @expired="onTurnstileExpired"
                    @error="onTurnstileError"
                />
            </div>

            <BaseButton
                type="submit"
                size="xl"
                class="h-12 w-full"
                :disabled="form.processing || !turnstileVerified || cooldownDetik > 0"
            >
                {{ labelTombolMasuk }}
            </BaseButton>
        </form>

        <div v-if="canUseGoogle" class="auth-divider relative my-4 text-center">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-outline-variant"></div>
            </div>
            <span class="relative bg-surface-white px-4 text-label-md font-medium text-text-muted">atau</span>
        </div>

        <GoogleAuthButton
            v-if="canUseGoogle"
            :href="route('google.redirect', { action: 'login', remember: form.remember ? '1' : '0' })"
            :loading="googleLoading"
            label="Masuk dengan Google"
            spacing-class="mb-2"
            @click="handleGoogleClick"
        />

        <p class="auth-footer text-center text-body-md text-text-body">
            Belum punya akun?
            <Link :href="route('register')" class="font-bold text-secondary hover:underline">
                Daftar sekarang
            </Link>
        </p>
    </AuthShell>
</template>
