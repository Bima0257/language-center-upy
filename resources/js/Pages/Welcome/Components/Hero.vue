<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconArrowRight, IconChevronLeft, IconChevronRight } from '@tabler/icons-vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';

const props = defineProps({
    slides: { type: Array, default: () => [] },
});

const TRANSITION_DURATION = 800;
const AUTOPLAY_INTERVAL = 5000;
const fallbackSlide = {
    id: 'fallback-hero',
    judul: 'Kuasai Tes Bahasa. Raih Masa Depanmu.',
    subjudul: 'Cara cerdas untuk berlatih dan sukses dengan metodologi berpengalaman.',
    gambar_url: null,
    teks_alternatif: null,
    label_cta: 'Jelajahi Materi',
    url_cta: '#features',
};

const activeIndex = ref(0);
const trackIndex = ref(props.slides.length > 1 ? 1 : 0);
const trackRef = ref(null);
const transitionEnabled = ref(true);
const isAnimating = ref(false);
const failedImages = ref(new Set());
const prefersReducedMotion = ref(false);

let transitionTimer = null;
let autoplayTimer = null;
let reduceMotionQuery = null;

const daftarSlide = computed(() => (props.slides.length ? props.slides : [fallbackSlide]));
const totalSlide = computed(() => daftarSlide.value.length);
const adaBanyakSlide = computed(() => totalSlide.value > 1);
const renderedSlides = computed(() => {
    if (!adaBanyakSlide.value) return daftarSlide.value;

    return [
        daftarSlide.value[totalSlide.value - 1],
        ...daftarSlide.value,
        daftarSlide.value[0],
    ];
});
const slideWidth = computed(() => `${100 / renderedSlides.value.length}%`);
const trackStyle = computed(() => ({
    width: `${renderedSlides.value.length * 100}%`,
    transform: `translate3d(-${(trackIndex.value * 100) / renderedSlides.value.length}%, 0, 0)`,
}));
const trackClass = computed(() => (
    transitionEnabled.value && !prefersReducedMotion.value ? 'hero-track--animated' : ''
));

const ctaClass = 'inline-flex h-12 items-center justify-center gap-2 rounded-full bg-accent px-6 text-label-md font-semibold text-on-accent transition-colors hover:bg-accent/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2';

watch(() => props.slides, () => {
    activeIndex.value = 0;
    isAnimating.value = false;
    failedImages.value = new Set();
    window.clearTimeout(transitionTimer);
    transitionTimer = null;
    hentikanAutoplay();

    posisikanTrack(adaBanyakSlide.value ? 1 : 0, jadwalkanAutoplay);
}, { deep: true });

onMounted(() => {
    if (typeof window === 'undefined') return;

    reduceMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    prefersReducedMotion.value = reduceMotionQuery.matches;
    reduceMotionQuery.addEventListener('change', handleReducedMotionChange);
    document.addEventListener('visibilitychange', tanganiVisibilitas);
    jadwalkanAutoplay();
});

onBeforeUnmount(() => {
    window.clearTimeout(transitionTimer);
    hentikanAutoplay();
    reduceMotionQuery?.removeEventListener('change', handleReducedMotionChange);
    document.removeEventListener('visibilitychange', tanganiVisibilitas);
});

function jadwalkanAutoplay() {
    hentikanAutoplay();

    if (!adaBanyakSlide.value || prefersReducedMotion.value || document.hidden || isAnimating.value) return;

    autoplayTimer = window.setTimeout(() => {
        autoplayTimer = null;

        if (!adaBanyakSlide.value || prefersReducedMotion.value || document.hidden || isAnimating.value) {
            jadwalkanAutoplay();

            return;
        }

        pindahSlide(1);
    }, AUTOPLAY_INTERVAL);
}

function hentikanAutoplay() {
    window.clearTimeout(autoplayTimer);
    autoplayTimer = null;
}

function tanganiVisibilitas() {
    if (document.hidden) {
        hentikanAutoplay();

        return;
    }

    jadwalkanAutoplay();
}

function handleReducedMotionChange(event) {
    prefersReducedMotion.value = event.matches;

    if (!event.matches) {
        jadwalkanAutoplay();

        return;
    }

    hentikanAutoplay();
    window.clearTimeout(transitionTimer);
    transitionTimer = null;
    isAnimating.value = false;

    posisikanTrack(adaBanyakSlide.value ? activeIndex.value + 1 : 0);
}

function posisikanTrack(index, onSelesai) {
    transitionEnabled.value = false;
    trackIndex.value = index;

    nextTick(() => {
        // Paksa reflow agar posisi baru diterapkan sebelum transisi diaktifkan kembali,
        // sehingga reset dari clone tidak ikut dianimasikan.
        void trackRef.value?.offsetWidth;
        transitionEnabled.value = true;
        onSelesai?.();
    });
}

function pindahSlide(arah) {
    if (!adaBanyakSlide.value) return;

    const targetIndex = (activeIndex.value + arah + totalSlide.value) % totalSlide.value;

    navigasiKe(targetIndex, arah);
}

function pilihSlide(index) {
    if (!adaBanyakSlide.value) return;

    if (index === activeIndex.value) {
        jadwalkanAutoplay();

        return;
    }

    navigasiKe(index, index > activeIndex.value ? 1 : -1);
}

function navigasiKe(targetIndex, arah) {
    if (!adaBanyakSlide.value || isAnimating.value || targetIndex === activeIndex.value) return;

    hentikanAutoplay();

    if (prefersReducedMotion.value) {
        activeIndex.value = targetIndex;
        posisikanTrack(targetIndex + 1);

        return;
    }

    const currentIndex = activeIndex.value;
    let nextTrackIndex = targetIndex + 1;

    if (arah > 0 && currentIndex === totalSlide.value - 1 && targetIndex === 0) {
        nextTrackIndex = trackIndex.value + 1;
    } else if (arah < 0 && currentIndex === 0 && targetIndex === totalSlide.value - 1) {
        nextTrackIndex = trackIndex.value - 1;
    }

    isAnimating.value = true;
    activeIndex.value = targetIndex;
    trackIndex.value = nextTrackIndex;

    window.clearTimeout(transitionTimer);
    transitionTimer = window.setTimeout(selesaikanTransisi, TRANSITION_DURATION + 80);
}

function selesaikanTransisi(event) {
    if (event && event.target !== event.currentTarget) return;
    if (!isAnimating.value) return;

    window.clearTimeout(transitionTimer);
    transitionTimer = null;

    let resetTrackIndex = null;

    if (trackIndex.value === 0) {
        resetTrackIndex = totalSlide.value;
    } else if (trackIndex.value === totalSlide.value + 1) {
        resetTrackIndex = 1;
    }

    if (resetTrackIndex === null) {
        isAnimating.value = false;
        jadwalkanAutoplay();

        return;
    }

    posisikanTrack(resetTrackIndex, () => {
        isAnimating.value = false;
        jadwalkanAutoplay();
    });
}

function nomorSlide(index) {
    if (!adaBanyakSlide.value) return 1;
    if (index === 0) return totalSlide.value;
    if (index === totalSlide.value + 1) return 1;

    return index;
}

function kelasUkuranJudul(judul) {
    const panjang = String(judul || '').length;

    if (panjang <= 50) return 'lg:text-[48px] xl:text-[56px] 2xl:text-[64px]';
    if (panjang <= 80) return 'lg:text-[40px] xl:text-[46px] 2xl:text-[50px]';

    return 'lg:text-[34px] xl:text-[38px] 2xl:text-[42px]';
}

function kelasUkuranSubjudul(subjudul) {
    const panjang = String(subjudul || '').length;

    if (panjang <= 140) return 'lg:text-[18px] xl:text-[19px] 2xl:text-[20px]';
    if (panjang <= 220) return 'lg:text-[17px] xl:text-[18px]';

    return 'lg:text-[15px] xl:text-[16px]';
}

function gambarTampil(slide) {
    return Boolean(slide.gambar_url) && !failedImages.value.has(slide.id);
}

function gambarPrioritas(index) {
    if (!adaBanyakSlide.value) return true;

    return index === 0 || index === 1 || index === totalSlide.value + 1;
}

function tandaiGambarGagal(id) {
    failedImages.value = new Set([...failedImages.value, id]);
}

function ctaUrl(slide) {
    return String(slide.url_cta || '').trim();
}

function ctaAktif(slide) {
    return Boolean(slide.label_cta) && isSafeCtaUrl(ctaUrl(slide));
}

function ctaEksternal(slide) {
    return /^https?:\/\//i.test(ctaUrl(slide));
}

function isSafeCtaUrl(url) {
    if (!url) return false;
    if (url.startsWith('/') || url.startsWith('#')) return true;

    return /^https?:\/\//i.test(url);
}
</script>

<template>
    <section
        class="relative w-full mb-12 px-4 md:px-app-margin"
        aria-roledescription="carousel"
        aria-label="Sorotan UPY Language Test"
    >
        <div class="relative md:px-16 lg:px-20">
            <div
                v-if="adaBanyakSlide"
                class="absolute left-0 top-1/2 z-30 hidden -translate-y-1/2 md:block"
            >
                <BaseIconButton
                    :size="40"
                    variant="outline"
                    class="bg-surface-white/95 shadow-soft"
                    aria-label="Slide sebelumnya"
                    @click="pindahSlide(-1)"
                >
                    <IconChevronLeft :size="18" />
                </BaseIconButton>
            </div>

            <div
                v-if="adaBanyakSlide"
                class="absolute right-0 top-1/2 z-30 hidden -translate-y-1/2 md:block"
            >
                <BaseIconButton
                    :size="40"
                    variant="outline"
                    class="bg-surface-white/95 shadow-soft"
                    aria-label="Slide berikutnya"
                    @click="pindahSlide(1)"
                >
                    <IconChevronRight :size="18" />
                </BaseIconButton>
            </div>

            <div class="relative">
                <div class="pointer-events-none absolute inset-x-2 inset-y-0 rounded-2xl shadow-soft" aria-hidden="true"></div>

                <div class="relative min-h-[340px] overflow-hidden lg:min-h-[360px]">
                    <div
                        ref="trackRef"
                        class="flex"
                        :class="trackClass"
                        :style="trackStyle"
                        @transitionend="selesaikanTransisi"
                    >
                        <div
                            v-for="(slide, index) in renderedSlides"
                            :key="`${slide.id}-${index}`"
                            class="shrink-0 px-2"
                            :style="{ width: slideWidth }"
                            :inert="index !== trackIndex"
                            :aria-hidden="index !== trackIndex ? 'true' : undefined"
                        >
                            <div
                                class="grid h-full min-h-[340px] grid-cols-1 overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-white lg:min-h-[360px]"
                                :class="gambarTampil(slide) ? 'lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)]' : ''"
                                role="group"
                                aria-roledescription="slide"
                                :aria-label="`Slide ${nomorSlide(index)} dari ${totalSlide}`"
                                :aria-live="index === trackIndex ? 'polite' : undefined"
                            >
                                <div
                                    v-if="gambarTampil(slide)"
                                    class="relative order-first aspect-[16/10] overflow-hidden bg-surface-container-low lg:order-last lg:aspect-auto lg:min-h-full"
                                >
                                    <img
                                        :src="slide.gambar_url"
                                        :alt="slide.teks_alternatif || slide.judul || ''"
                                        class="h-full w-full object-cover"
                                        :loading="gambarPrioritas(index) ? 'eager' : 'lazy'"
                                        decoding="async"
                                        @error="tandaiGambarGagal(slide.id)"
                                    />

                                    <svg
                                        class="pointer-events-none absolute inset-y-0 left-0 z-10 hidden h-full w-28 text-surface-white lg:block xl:w-36"
                                        viewBox="0 0 100 800"
                                        preserveAspectRatio="none"
                                        aria-hidden="true"
                                    >
                                        <path
                                            fill="currentColor"
                                            d="M 90 0 C 100 120, 84 260, 64 380 C 44 510, 14 660, 0 800 L 0 0 Z"
                                        />
                                    </svg>
                                </div>

                                <div
                                    class="order-last flex flex-col justify-center px-6 py-6 sm:px-8 md:px-10 lg:order-first"
                                    :class="[
                                        gambarTampil(slide)
                                            ? 'lg:pl-8 lg:pr-0 xl:pl-10 xl:pr-0'
                                            : 'lg:px-14',
                                        gambarTampil(slide) ? '' : 'max-w-3xl',
                                    ]"
                                >
                                    <h1
                                        class="max-w-2xl text-3xl font-semibold leading-[1.15] text-text-heading sm:text-4xl"
                                        :class="kelasUkuranJudul(slide.judul)"
                                    >
                                        {{ slide.judul }}
                                    </h1>

                                    <p
                                        v-if="slide.subjudul"
                                        class="mt-3 max-w-xl text-body-md leading-relaxed text-text-muted"
                                        :class="kelasUkuranSubjudul(slide.subjudul)"
                                    >
                                        {{ slide.subjudul }}
                                    </p>

                                    <div v-if="ctaAktif(slide)" class="mt-6">
                                        <a
                                            v-if="ctaEksternal(slide)"
                                            :href="ctaUrl(slide)"
                                            :class="ctaClass"
                                            :tabindex="index === trackIndex ? 0 : -1"
                                            rel="noopener noreferrer"
                                        >
                                            {{ slide.label_cta }}
                                            <IconArrowRight :size="18" />
                                        </a>
                                        <Link
                                            v-else
                                            :href="ctaUrl(slide)"
                                            :class="ctaClass"
                                            :tabindex="index === trackIndex ? 0 : -1"
                                        >
                                            {{ slide.label_cta }}
                                            <IconArrowRight :size="18" />
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="adaBanyakSlide" class="mt-4 flex items-center justify-center gap-2">
            <button
                v-for="(slide, index) in daftarSlide"
                :key="slide.id"
                type="button"
                class="h-2 rounded-full transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 motion-reduce:transition-none"
                :class="index === activeIndex
                    ? 'w-6 bg-primary'
                    : 'w-2 bg-outline-variant hover:bg-primary/50'"
                :aria-label="`Tampilkan slide ${index + 1}`"
                :aria-current="index === activeIndex ? 'true' : undefined"
                @click="pilihSlide(index)"
            />
        </div>
    </section>
</template>

<style scoped>
.hero-track--animated {
    transition: transform 800ms cubic-bezier(0.22, 1, 0.36, 1);
    will-change: transform;
}

@media (prefers-reduced-motion: reduce) {
    .hero-track--animated {
        transition: none;
        will-change: auto;
    }
}
</style>
