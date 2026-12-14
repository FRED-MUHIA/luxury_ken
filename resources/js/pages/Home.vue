<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import api from '../api';
import ProductCard from '../components/ProductCard.vue';
import { onStorefrontUpdate } from '../storefrontSync';

const fallbackData = {
  banners: [], categories: [], best_sellers: [], new_arrivals: [], special_offers: [], brands: [], testimonials: [],
  content: { home: { hero_button_text: 'Shop the collection' } },
};

const withFallbacks = (payload = {}) => ({
  ...fallbackData,
  ...payload,
  banners: Array.isArray(payload.banners) ? payload.banners : [],
  categories: Array.isArray(payload.categories) ? payload.categories : [],
  best_sellers: Array.isArray(payload.best_sellers) ? payload.best_sellers : [],
  new_arrivals: Array.isArray(payload.new_arrivals) ? payload.new_arrivals : [],
  special_offers: Array.isArray(payload.special_offers) ? payload.special_offers : [],
  brands: Array.isArray(payload.brands) ? payload.brands : [],
  testimonials: Array.isArray(payload.testimonials) ? payload.testimonials : [],
  content: { ...fallbackData.content, ...(payload.content || {}), home: { ...fallbackData.content.home, ...(payload.content?.home || {}) } },
});

const data = ref(withFallbacks());
const homeRoot = ref(null);
const motionReady = ref(false);
const activeSlide = ref(0);
const isPlaying = ref(true);
const content = computed(() => data.value.content?.home || {});
const currentBanner = computed(() => data.value.banners[activeSlide.value] || null);
const heroImage = computed(() => content.value.hero_image || currentBanner.value?.image || '/images/banners/luxury-apparel-hero-winter.jpg');
const heroTitleWords = computed(() => ((content.value.hero_content_override ? content.value.hero_title : currentBanner.value?.title) || content.value.hero_title || 'All about feeling good.').split(/\s+/).filter(Boolean));
const bestSellers = computed(() => data.value.best_sellers.slice(0, 8));
const arrivals = computed(() => data.value.new_arrivals.slice(0, 8));
const featuredCategories = computed(() => data.value.categories.slice(0, 8));
const editorialCards = computed(() => {
  const configured = (content.value.editorial_cards || []).filter((card) => card.title);
  return configured.length ? configured : data.value.categories.slice(0, 2).map((category, index) => ({
    eyebrow: index === 0 ? 'Made for your everyday' : 'Comfort, wherever you go',
    title: category.name,
    image: category.image,
    url: `/category/${category.slug}`,
  }));
});
const brandCards = computed(() => {
  const configured = (content.value.brand_cards || []).filter((card) => card.label);
  return configured.length ? configured : data.value.categories.slice(0, 6).map((category) => ({
    label: category.name, image: category.image, url: `/category/${category.slug}`,
  }));
});
const colorEdits = computed(() => {
  const seen = new Set();
  return [...data.value.best_sellers, ...data.value.new_arrivals].flatMap((product) => {
    const color = product.specifications?.find((item) => item.attribute?.toLowerCase() === 'color')?.value;
    const key = color?.toLowerCase();
    if (!color || seen.has(key)) return [];
    seen.add(key);
    return [{ name: color, product }];
  }).slice(0, 5);
});
let rotationTimer;
let stopStorefrontSync;
let motionObserver;

async function loadHome() {
  try {
    data.value = withFallbacks((await api.get('/home')).data);
    activeSlide.value = 0;
  } catch (error) {
    console.error('Unable to load homepage API data. Showing storefront fallback content.', error);
    data.value = withFallbacks();
  }
}

function setSlide(index) {
  if (!data.value.banners.length) return;
  activeSlide.value = (index + data.value.banners.length) % data.value.banners.length;
}

function togglePlayback() {
  isPlaying.value = !isPlaying.value;
}

onMounted(async () => {
  await loadHome();
  stopStorefrontSync = onStorefrontUpdate(loadHome);
  rotationTimer = setInterval(() => {
    if (isPlaying.value && data.value.banners.length > 1) setSlide(activeSlide.value + 1);
  }, 7000);
  await nextTick();
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  motionReady.value = true;
  await nextTick();
  const revealItems = homeRoot.value?.querySelectorAll('[data-reveal]') || [];
  if (!('IntersectionObserver' in window)) {
    revealItems.forEach((item) => item.classList.add('is-visible'));
    return;
  }
  motionObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      motionObserver.unobserve(entry.target);
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });
  revealItems.forEach((item) => motionObserver.observe(item));
});

onUnmounted(() => {
  clearInterval(rotationTimer);
  motionObserver?.disconnect();
  stopStorefrontSync?.();
});
</script>

<template>
  <div ref="homeRoot" class="store-home" :class="{ 'is-motion-ready': motionReady }">
    <section class="home-hero" data-reveal="hero">
      <img class="home-hero-image" :src="heroImage" alt="LUXURY seasonal clothing collection" loading="eager" fetchpriority="high" decoding="async">
      <div class="home-hero-shade"></div>
      <div class="home-hero-copy">
        <h1><span v-for="(word, index) in heroTitleWords" :key="`${index}-${word}`" :class="{ 'home-hero-title-italic': index % 2 === 1 }">{{ word }}<span v-if="index < heroTitleWords.length - 1">&nbsp;</span></span></h1>
        <p class="home-hero-description">{{ (content.hero_content_override ? content.hero_description : currentBanner?.subtitle) || content.hero_description || content.hero_subtitle || 'Made to move, made to unwind, and here just in time for the holidays.' }}</p>
        <div class="home-hero-actions">
          <RouterLink class="home-button home-button-light" :to="content.hero_women_button_url || '/category/women'">{{ content.hero_women_button_text || 'Shop Women’s New' }}</RouterLink>
          <RouterLink class="home-button home-button-dark" :to="content.hero_men_button_url || '/category/men'">{{ content.hero_men_button_text || 'Shop Men’s New' }}</RouterLink>
        </div>
      </div>
      <div v-if="data.banners.length > 1" class="home-hero-controls" aria-label="Campaign slides">
        <button :aria-label="isPlaying ? 'Pause campaigns' : 'Play campaigns'" @click="togglePlayback"><i :class="isPlaying ? 'fa-solid fa-pause' : 'fa-solid fa-play'"></i></button>
        <button aria-label="Previous campaign" @click="setSlide(activeSlide - 1)"><i class="fa-solid fa-chevron-left"></i></button>
        <button aria-label="Next campaign" @click="setSlide(activeSlide + 1)"><i class="fa-solid fa-chevron-right"></i></button>
      </div>
      <div v-if="data.banners.length > 1" class="home-hero-dots" aria-label="Campaign slides">
        <button v-for="(_, index) in data.banners" :key="index" :aria-label="`Show campaign ${index + 1}`" :class="{ active: index === activeSlide }" @click="setSlide(index)"></button>
      </div>
    </section>

    <section class="home-gift-banner" data-reveal aria-label="The seasonal gift edit">
      <img :src="content.gift_image || '/images/banners/luxury-apparel-gift.jpg'" :alt="content.gift_title || 'Seasonal clothing gifts'" loading="lazy">
      <div class="home-gift-copy">
        <p class="home-eyebrow">{{ content.gift_eyebrow || 'The seasonal gift edit' }}</p>
        <h2>{{ content.gift_title || 'Good things to give.' }}</h2>
        <p>{{ content.gift_description || 'Comfortable favorites for everyone on your list.' }}</p>
        <RouterLink class="home-button home-button-dark" :to="content.gift_button_url || '/category/accessories'">{{ content.gift_button_text || 'Explore gift ideas' }} <span aria-hidden="true">↗</span></RouterLink>
      </div>
    </section>

    <section v-if="bestSellers.length" class="home-section home-trending" data-reveal>
      <div class="home-section-heading"><h2 class="home-trend-title">{{ content.best_sellers_title || 'THE TREND REPORT' }}</h2><RouterLink class="home-view-link" :to="content.best_sellers_url || '/shop?sort=popular'">{{ content.best_sellers_link || 'Browse deals' }} <span aria-hidden="true">↗</span></RouterLink></div>
      <div class="home-trend-grid">
        <article v-for="product in bestSellers.slice(0, 4)" :key="product.id" class="home-trend-card" data-reveal>
          <RouterLink class="home-trend-image" :to="`/product/${product.slug}`" :aria-label="`View ${product.name}`">
            <img :src="product.primary_image || product.images?.[0]?.image_path || '/images/products/placeholder.svg'" :alt="product.name" loading="lazy">
            <span class="product-status-badge">Trending</span>
          </RouterLink>
          <RouterLink class="home-trend-title-link" :to="`/product/${product.slug}`">{{ product.name }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></RouterLink>
        </article>
      </div>
    </section>

    <section v-if="editorialCards.length" class="home-editorial-grid" data-reveal>
      <RouterLink v-for="(card, index) in editorialCards" :key="`${card.title}-${index}`" :to="card.url || '/shop'" class="home-editorial-card" data-reveal :class="`editorial-${index + 1}`">
        <img :src="card.image || '/images/products/placeholder.svg'" :alt="card.title" loading="lazy">
        <span class="home-editorial-overlay"></span>
        <div><p class="home-eyebrow">{{ card.eyebrow }}</p><h2>{{ card.title }}</h2><span class="home-editorial-link">Explore collection&nbsp; ↗</span></div>
      </RouterLink>
    </section>

    <section v-if="brandCards.length" class="home-brand-collections" data-reveal>
      <h2>{{ content.brand_title || 'SHOP BY BRAND' }}</h2>
      <div class="home-brand-collection-grid">
        <RouterLink v-for="(card, index) in brandCards.slice(0, 8)" :key="`${card.label}-${index}`" class="home-brand-collection-card" data-reveal :to="card.url || '/shop'">
          <img :src="card.image || '/images/products/placeholder.svg'" :alt="`LUXURY ${card.label}`" loading="lazy">
          <span class="home-brand-collection-mark">LUXURY</span>
          <strong>{{ card.label }}</strong>
        </RouterLink>
      </div>
    </section>

    <section v-if="data.special_offers.length" class="home-section home-offers" data-reveal>
      <div class="home-section-heading">
        <div><p class="home-eyebrow">{{ content.offers_label || 'Worth a closer look' }}</p><h2>{{ content.offers_title || 'Current offers' }}</h2></div>
        <RouterLink class="home-view-link" :to="content.offers_link_url || '/shop'">{{ content.offers_link_text || 'Shop everything' }} <span aria-hidden="true">↗</span></RouterLink>
      </div>
      <div class="home-offer-grid">
        <a v-for="offer in data.special_offers" :key="offer.id" class="home-offer-card" :href="offer.link_url || '/shop'" :aria-label="offer.title">
          <img :src="offer.image" :alt="offer.title" loading="lazy">
          <span class="home-offer-arrow" aria-hidden="true">↗</span>
        </a>
      </div>
    </section>

    <section v-if="arrivals.length" class="home-section home-new-arrivals" data-reveal>
      <div class="home-section-heading">
        <div><p class="home-eyebrow">{{ content.new_arrivals_eyebrow || 'Fresh on the shelves' }}</p><h2>{{ content.new_arrivals_title || 'Just landed' }}</h2></div>
        <RouterLink class="home-view-link" :to="content.new_arrivals_url || '/shop?sort=newest'">{{ content.new_arrivals_link || 'See new arrivals' }} <span aria-hidden="true">↗</span></RouterLink>
      </div>
      <div class="home-product-rail"><ProductCard v-for="product in arrivals" :key="product.id" :product="product" compact badge-label="New" /></div>
    </section>

    <section v-if="colorEdits.length" class="home-section home-colors" data-reveal>
      <div class="home-section-heading">
        <div><p class="home-eyebrow">{{ content.colors_eyebrow || 'Find your shade' }}</p><h2>{{ content.colors_title || 'Shop by color' }}</h2></div>
      </div>
      <div class="home-color-rail">
        <RouterLink v-for="item in colorEdits" :key="item.name" class="home-color-card" data-reveal :to="{ path: '/shop', query: { color: item.name } }">
          <img :src="item.product.primary_image || item.product.images?.[0]?.image_path || '/images/products/placeholder.svg'" :alt="`${item.name} clothing`" loading="lazy">
          <span>{{ item.name }}</span>
        </RouterLink>
      </div>
    </section>

    <section class="home-closing-banner" data-reveal :style="{ '--closing-image': `url('${content.closing_image || heroImage}')` }">
      <div><p class="home-eyebrow">{{ content.closing_eyebrow || 'A new perspective on performance' }}</p><h2>{{ content.closing_title || 'Move through your own way.' }}</h2><RouterLink class="home-button home-button-dark" :to="content.closing_button_url || '/category/activewear'">{{ content.closing_button_text || 'Shop activewear' }} <span aria-hidden="true">↗</span></RouterLink></div>
      <img v-if="content.closing_overlay_image" class="home-closing-overlay-image" :src="content.closing_overlay_image" alt="" loading="lazy">
    </section>

  </div>
</template>
