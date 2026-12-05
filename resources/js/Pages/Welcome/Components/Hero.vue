<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { A11y, Autoplay } from 'swiper/modules';
import { IconArrowRight, IconChevronLeft, IconChevronRight } from '@tabler/icons-vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import 'swiper/css';
import 'swiper/css/a11y';

const props = defineProps({
    slides: { type: Array, default: () => [] },
});

const TRANSITION_DURATION = 800;
const AUTOPLAY_INTERVAL = 5000;
const modules = [Autoplay, A11y];
const fallbackSlide = {
    id: 'fallback-hero',
    judul: 'Kuasai Tes Bahasa. Raih Masa Depanmu.',
    subjudul: 'Cara cerdas untuk berlatih dan sukses dengan metodologi berpengalaman.',
    gambar_url: null,
    teks_alternatif: null,
    label_cta: 'Jelajahi Materi',
    url_cta: '#program-tes',
};

const activeIndex = ref(0);
const swiperInstance = ref(null);
const failedImages = ref(new Set());
const prefersReducedMotion = ref(false);

let reduceMotionQuery = null;

const daftarSlide = computed(() => (props.slides.length ? props.slides : [fallbackSlide]));
const totalSlide = computed(() => daftarSlide.value.length);
const adaBanyakSlide = computed(() => totalSlide.value > 1);
const autoplayOptions = computed(() => {
    if (!adaBanyakSlide.value || prefersReducedMotion.value) return false;

    return {
        delay: AUTOPLAY_INTERVAL,
        disableOnInteraction: false,
        pauseOnMouseEnter: false,
    };
});
const swiperSpeed = computed(() => (prefersReducedMotion.value ? 0 : TRANSITION_DURATION));
const ctaClass = 'inline-flex h-12 items-center justify-center gap-2 rounded-full bg-accent px-6 text-label-md font-semibold text-on-accent transition-colors hover:bg-accent/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2';

watch(() => props.slides, () => {
    activeIndex.value = 0;
    failedImages.value = new Set();

    nextTick(() => {
        const swiper = swiperInstance.value;

        if (!swiper) return;

        swiper.update();

        if (adaBanyakSlide.value) {
            swiper.slideToLoop(0, 0);
        } else {
            swiper.slideTo(0, 0);
        }

        sinkronkanAksesibilitas(swiper);
        restartAutoplay(swiper);
    });
}, { deep: true });

watch(prefersReducedMotion, (reduced) => {
    const swiper = swiperInstance.value;

    if (!swiper) return;

    if (reduced) {
        swiper.autoplay?.stop();

        const index = swiper.realIndex ?? 0;

        if (adaBanyakSlide.value) {
            swiper.slideToLoop(index, 0);
        } else {
            swiper.slideTo(0, 0);
        }

        return;
    }

    nextTick(() => {
        if (swiperInstance.value === swiper) {
            restartAutoplay(swiper);
        }
    });
});

onMounted(() => {
    if (typeof window === 'undefined') return;

    reduceMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    prefersReducedMotion.value = reduceMotionQuery.matches;
    reduceMotionQuery.addEventListener('change', handleReducedMotionChange);
    document.addEventListener('visibilitychange', tanganiVisibilitas);
});

onBeforeUnmount(() => {
    reduceMotionQuery?.removeEventListener('change', handleReducedMotionChange);
    document.removeEventListener('visibilitychange', tanganiVisibilitas);
    swiperInstance.value = null;
});

function handleReducedMotionChange(event) {
    prefersReducedMotion.value = event.matches;
}

function tanganiVisibilitas() {
    const swiper = swiperInstance.value;

    if (!swiper?.autoplay) return;

    if (document.hidden) {
        swiper.autoplay.stop();

        return;
    }

    restartAutoplay(swiper);
}

function restartAutoplay(swiper) {
    if (!swiper?.autoplay) return;

    swiper.autoplay.stop();

    if (prefersReducedMotion.value || !adaBanyakSlide.value || document.hidden || !swiper.params.autoplay) return;

    swiper.autoplay.start();
}

function onSwiper(swiper) {
    swiperInstance.value = swiper;

    nextTick(() => {
        sinkronkanAksesibilitas(swiper);
    });
}

function onSlideChange(swiper) {
    activeIndex.value = swiper.realIndex ?? 0;
    sinkronkanAksesibilitas(swiper);
}

function onSlideChangeTransitionEnd(swiper) {
    sinkronkanAksesibilitas(swiper);
    restartAutoplay(swiper);
}

function sinkronkanAksesibilitas(swiper) {
    swiper.slides.forEach((slide, index) => {
        const aktif = index === swiper.activeIndex;

        slide.toggleAttribute('inert', !aktif);

        if (aktif) {
            slide.removeAttribute('aria-hidden');
            slide.setAttribute('aria-live', 'polite');
        } else {
            slide.setAttribute('aria-hidden', 'true');
            slide.removeAttribute('aria-live');
        }

        slide.querySelectorAll('a, button').forEach((element) => {
            if (aktif) {
                element.removeAttribute('tabindex');
            } else {
                element.setAttribute('tabindex', '-1');
            }
        });
    });
}

function pindahSlide(arah) {
    const swiper = swiperInstance.value;

    if (!swiper || !adaBanyakSlide.value) return;

    if (arah > 0) {
        swiper.slideNext();
    } else {
        swiper.slidePrev();
    }
}

function pilihSlide(index) {
    const swiper = swiperInstance.value;

    if (!swiper || !adaBanyakSlide.value || index === activeIndex.value) return;

    swiper.slideToLoop(index);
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

    return index <= 1 || index === totalSlide.value - 1;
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
        id="home"
        class="relative w-full mb-12 scroll-mt-[88px] md:scroll-mt-4"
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

                <div class="relative min-h-[340px] lg:min-h-[360px]">
                    <Swiper
                        class="hero-swiper"
                        :modules="modules"
                        :loop="adaBanyakSlide"
                        :speed="swiperSpeed"
                        :slides-per-view="1"
                        :space-between="0"
                        :autoplay="autoplayOptions"
                        :a11y="{ enabled: true }"
                        @swiper="onSwiper"
                        @slideChange="onSlideChange"
                        @slideChangeTransitionEnd="onSlideChangeTransitionEnd"
                    >
                        <SwiperSlide
                            v-for="(slide, index) in daftarSlide"
                            :key="slide.id"
                            class="h-auto"
                            :inert="index !== activeIndex"
                            :aria-hidden="index !== activeIndex ? 'true' : undefined"
                        >
                            <div class="h-full px-2">
                                <div
                                    class="grid h-full min-h-[340px] grid-cols-1 overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-white lg:min-h-[360px]"
                                    :class="gambarTampil(slide) ? 'lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)]' : ''"
                                    role="group"
                                    aria-roledescription="slide"
                                    :aria-label="`Slide ${index + 1} dari ${totalSlide}`"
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
                                                rel="noopener noreferrer"
                                            >
                                                {{ slide.label_cta }}
                                                <IconArrowRight :size="18" />
                                            </a>
                                            <Link
                                                v-else
                                                :href="ctaUrl(slide)"
                                                :class="ctaClass"
                                            >
                                                {{ slide.label_cta }}
                                                <IconArrowRight :size="18" />
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </SwiperSlide>
                    </Swiper>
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
.hero-swiper {
    --swiper-wrapper-transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1);
}

.hero-swiper :deep(.swiper-wrapper) {
    align-items: stretch;
}

.hero-swiper :deep(.swiper-slide) {
    height: auto;
}
</style>
