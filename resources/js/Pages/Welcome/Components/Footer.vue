<script setup>
import { IconWorld, IconBrandGithub } from '@tabler/icons-vue';
</script>

<template>
    <footer class="bg-surface-container w-full border-t border-outline-variant/30">
        <div class="mx-auto w-full max-w-[1600px] px-4 md:px-12 xl:px-20 py-12 flex flex-col md:flex-row justify-between gap-8">
            <div class="max-w-xs">
                <div class="flex items-center gap-2 mb-4">
                    <img src="/assets/image/brand/logo-upy.png" alt="UPY Language Test" class="h-7 w-auto object-contain" />
                    <span class="text-title-lg font-bold text-text-heading">UPY Language Test</span>
                </div>
                <p class="text-text-body text-body-md mb-6">
                    Memberdayakan mahasiswa di seluruh Indonesia dengan persiapan Tes Bahasa dan bimbingan ahli.
                </p>
                <div class="flex gap-4">
                    <a href="#" class="w-8 h-8 rounded-full bg-surface-white flex items-center justify-center text-primary hover:bg-primary-container hover:text-on-primary-container transition-colors">
                        <IconWorld :size="16" />
                    </a>
                    <a href="#" class="w-8 h-8 rounded-full bg-surface-white flex items-center justify-center text-primary hover:bg-primary-container hover:text-on-primary-container transition-colors">
                        <IconBrandGithub :size="16" />
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-8 md:gap-16">
                <div>
                    <h4 class="text-text-heading font-bold mb-4 text-label-md">Produk</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Kursus</a></li>
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Harga</a></li>
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Metode</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-text-heading font-bold mb-4 text-label-md">Perusahaan</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Tentang</a></li>
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Cerita Sukses</a></li>
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Keamanan</a></li>
                    </ul>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <h4 class="text-text-heading font-bold mb-4 text-label-md">Legal</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Ketentuan Layanan</a></li>
                        <li><a href="#" class="text-text-body text-label-md hover:text-secondary-container hover:underline transition-colors">Kebijakan Privasi</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="w-full border-t border-outline-variant/30">
            <div class="mx-auto w-full max-w-[1600px] px-4 md:px-12 xl:px-20 py-6 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-text-muted text-label-md">&copy; 2026 UPY Language Test. Hak cipta dilindungi.</p>
            </div>
        </div>
    </footer>
</template>
