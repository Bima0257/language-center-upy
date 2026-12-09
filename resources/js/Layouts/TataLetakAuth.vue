<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-surface">
        <header class="w-full border-b border-outline-variant bg-surface-white">
            <div class="mx-auto flex h-16 w-full max-w-[1440px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-10">
                <Link
                    href="/"
                    class="flex shrink-0 items-center gap-2 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2"
                    title="UPY Language Test"
                    aria-label="Kembali ke UPY Language Test"
                >
                    <img
                        src="/assets/image/brand/logo-upy.png"
                        alt="Logo UPY Language Test"
                        class="h-8 w-8 object-contain"
                    />
                    <span class="hidden text-[15px] font-semibold leading-tight text-text-heading lg:inline">
                        UPY Language Test
                    </span>
                </Link>

                <Link
                    :href="route('login')"
                    class="inline-flex h-9 items-center rounded-md px-3 text-[14px] font-medium text-text-body transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2"
                >
                    Masuk
                </Link>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-[520px]">
                <slot />
            </div>
        </main>
    </div>
</template>
