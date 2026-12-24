<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import api from '../api';
import ProductCard from '../components/ProductCard.vue';
import { onStorefrontUpdate } from '../storefrontSync';
import { useShopStore } from '../stores/shop';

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
const homeLoaded = ref(false);
const homeLoadFailed = ref(false);
const shop = useShopStore();
const homeRoot = ref(null);
const motionReady = ref(false);
const activeSlide = ref(0);
const saleProductIndex = ref(0);
const activeJustLandedTab = ref('New In');
const justLandedProducts = ref([]);
const justLandedLoading = ref(false);
const saleNow = ref(Date.now());
const justLandedTabs = computed(() => {
  const fixedTabs = ['For You', 'New In', 'Sale'];
  const categoryNames = shop.categories
    .map((category) => category.name?.trim())
    .filter(Boolean)
    .filter((name) => !fixedTabs.some((tab) => tab.toLowerCase() === name.toLowerCase()));

  return [...fixedTabs, ...new Map(categoryNames.map((name) => [name.toLowerCase(), name])).values()];
});
const content = computed(() => data.value.content?.home || {});
const currentBanner = computed(() => data.value.banners[activeSlide.value] || null);
const heroImage = computed(() => currentBanner.value?.image || content.value.hero_image || '/images/banners/luxury-apparel-hero-winter.jpg');
const heroTitleWords = computed(() => (currentBanner.value?.title || content.value.hero_title || 'All about feeling good.').split(/\s+/).filter(Boolean));
const bestSellers = computed(() => data.value.best_sellers.slice(0, 8));
const arrivals = computed(() => data.value.new_arrivals.slice(0, 8));
const saleProducts = computed(() => {
  const products = [...data.value.best_sellers, ...data.value.new_arrivals];
  const unique = [...new Map(products.map((product) => [product.id, product])).values()];
  const discounted = unique.filter((product) => Number(product.sale_price) > 0);
  return (discounted.length >= 2 ? discounted : unique).slice(0, 8);
});
const visibleSaleProducts = computed(() => {
  if (saleProducts.value.length <= 2) return saleProducts.value;
  return [0, 1].map((offset) => saleProducts.value[(saleProductIndex.value + offset) % saleProducts.value.length]);
});
const saleCountdown = computed(() => {
  const now = new Date(saleNow.value);
  const midnight = new Date(now);
  midnight.setHours(24, 0, 0, 0);
  const total = Math.max(0, Math.floor((midnight.getTime() - now.getTime()) / 1000));
  return [Math.floor(total / 3600), Math.floor((total % 3600) / 60), total % 60]
    .map((value) => String(value).padStart(2, '0'));
});
const productColor = (product) => product.specifications?.find((item) => item.attribute?.toLowerCase() === 'color')?.value || '';
const productColorSwatch = (product) => {
  const color = productColor(product).toLowerCase();
  if (color.includes('black')) return '#171717';
  if (color.includes('white')) return '#fff';
  if (color.includes('green')) return '#47764b';
  if (color.includes('blue')) return '#426887';
  if (color.includes('red')) return '#a43d35';
  if (color.includes('pink')) return '#d991a9';
  if (color.includes('yellow')) return '#e1c448';
  if (color.includes('brown')) return '#765439';
  return '#999';
};
const trendingCategories = computed(() => data.value.categories.slice(0, 8));
const brandCards = computed(() => (content.value.brand_cards || []).filter((card) => card.logo));
let justLandedRequest = 0;
let rotationTimer;
let saleCountdownTimer;
let stopStorefrontSync;
let motionObserver;

async function loadHome() {
  try {
    data.value = withFallbacks((await api.get('/home')).data);
    activeSlide.value = 0;
    homeLoaded.value = true;
    homeLoadFailed.value = false;
  } catch (error) {
    console.error('Unable to load homepage API data.', error);
    if (!homeLoaded.value) homeLoadFailed.value = true;
  }
  if (homeLoaded.value) await loadJustLandedProducts();
}

async function loadJustLandedProducts() {
  const requestId = ++justLandedRequest;
  const tab = activeJustLandedTab.value;

  if (tab === 'For You') {
    justLandedLoading.value = true;
    try {
      const response = await api.get('/products/for-you');
      if (requestId === justLandedRequest) justLandedProducts.value = response.data.data || [];
    } catch (error) {
      if (requestId === justLandedRequest) justLandedProducts.value = [];
      console.error('Unable to load personalized homepage products.', error);
    } finally {
      if (requestId === justLandedRequest) justLandedLoading.value = false;
    }
    return;
  }
  if (tab === 'New In') {
    justLandedProducts.value = arrivals.value;
    justLandedLoading.value = false;
    return;
  }

  justLandedLoading.value = true;
  try {
    const params = { per_page: 8, sort: 'newest' };
    if (tab === 'Sale') {
      params.sale_only = 1;
    } else {
      const category = shop.categories.find((item) => item.name?.trim().toLowerCase() === tab.toLowerCase());
      if (category) params.category = category.slug;
    }

    const response = await api.get('/products', { params });
    if (requestId === justLandedRequest) justLandedProducts.value = response.data.data || [];
  } catch (error) {
    if (requestId === justLandedRequest) justLandedProducts.value = [];
    console.error('Unable to load products for the selected homepage category.', error);
  } finally {
    if (requestId === justLandedRequest) justLandedLoading.value = false;
  }
}

function setSlide(index) {
  if (!data.value.banners.length) return;
  activeSlide.value = (index + data.value.banners.length) % data.value.banners.length;
}

watch(activeJustLandedTab, loadJustLandedProducts);

onMounted(async () => {
  saleCountdownTimer = setInterval(() => { saleNow.value = Date.now(); }, 1000);
  await loadHome();
  stopStorefrontSync = onStorefrontUpdate(loadHome);
  rotationTimer = setInterval(() => {
    if (data.value.banners.length > 1) setSlide(activeSlide.value + 1);
    if (saleProducts.value.length > 2) {
      saleProductIndex.value = (saleProductIndex.value + 1) % saleProducts.value.length;
    }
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
  clearInterval(saleCountdownTimer);
  motionObserver?.disconnect();
  stopStorefrontSync?.();
});
</script>

<template>
  <div v-if="homeLoaded" ref="homeRoot" class="store-home" :class="{ 'is-motion-ready': motionReady }">
    <section class="home-hero" data-reveal="hero">
      <img class="home-hero-image" :src="heroImage" alt="LUXURY seasonal clothing collection" loading="eager" fetchpriority="high" decoding="async">
      <div class="home-hero-shade"></div>
      <div class="home-hero-copy">
        <h1><em class="home-hero-banner-title"><span v-for="(word, index) in heroTitleWords" :key="`${index}-${word}`" :class="{ 'home-hero-title-accent': index >= heroTitleWords.length - 2 }">{{ word }}<span v-if="index < heroTitleWords.length - 1">&nbsp;</span></span></em></h1>
        <p class="home-hero-description">{{ currentBanner?.subtitle || content.hero_description || content.hero_subtitle || 'Made to move, made to unwind, and here just in time for the holidays.' }}</p>
        <RouterLink class="home-hero-cta" :to="currentBanner?.button_url || content.hero_women_button_url || '/shop'">{{ currentBanner?.button_text || content.hero_button_text || 'Shop now' }} <span aria-hidden="true">→</span></RouterLink>
      </div>
      <div v-if="data.banners.length > 1" class="home-hero-controls" aria-label="Campaign slides">
        <button aria-label="Previous campaign" @click="setSlide(activeSlide - 1)"><i class="fa-solid fa-chevron-left"></i></button>
        <button aria-label="Next campaign" @click="setSlide(activeSlide + 1)"><i class="fa-solid fa-chevron-right"></i></button>
      </div>
      <div v-if="data.banners.length > 1" class="home-hero-dots" aria-label="Campaign slides">
        <button v-for="(_, index) in data.banners" :key="index" :aria-label="`Show campaign ${index + 1}`" :class="{ active: index === activeSlide }" @click="setSlide(index)"></button>
      </div>
    </section>

    <section v-if="trendingCategories.length" class="home-section home-trending" data-reveal>
      <div class="home-section-heading"><h2 class="home-trend-title">{{ content.best_sellers_title || 'TRENDING STYLES' }}</h2><RouterLink class="home-view-link" :to="content.best_sellers_url || '/shop?sort=popular'">{{ content.best_sellers_link || 'Browse deals' }} <span aria-hidden="true">↗</span></RouterLink></div>
      <div class="home-trend-grid">
        <RouterLink v-for="category in trendingCategories.slice(0, 4)" :key="category.id" class="home-trend-card" data-reveal :to="`/category/${category.slug}`" :aria-label="`Shop ${category.name}`">
          <span class="home-trend-image">
            <img :src="category.image || '/images/products/placeholder.svg'" :alt="category.name" loading="lazy">
            <img v-if="category.logo" class="home-trend-logo" :src="category.logo" :alt="`${category.name} logo`" loading="lazy">
            <span v-else class="home-trend-logo-text">{{ category.name }}</span>
          </span>
        </RouterLink>
      </div>
    </section>

    <section v-if="saleProducts.length" class="home-sale-feature" data-reveal :aria-label="content.sale_title || 'Sale feature'">
      <RouterLink class="home-sale-campaign" :to="content.sale_link_url || '/shop?sort=popular'" :style="{ '--sale-image': `url('${content.sale_image || heroImage}')` }">
        <span class="home-sale-shop">{{ content.sale_button_text || 'SHOP NOW' }} <span aria-hidden="true">→</span></span>
      </RouterLink>
      <div class="home-sale-content">
        <header class="home-sale-heading">
          <h2>{{ content.sale_title || 'EXTRA SALE 30% OFF' }}</h2>
          <p>{{ content.sale_description || 'What’s more, we do it right! A full administration printing background.' }}</p>
          <div class="home-sale-countdown" :aria-label="content.sale_countdown_label || 'Sale ends at midnight'">
            <span>{{ saleCountdown[0] }}</span><i>:</i><span>{{ saleCountdown[1] }}</span><i>:</i><span>{{ saleCountdown[2] }}</span>
          </div>
        </header>
        <div class="home-sale-products-wrap">
          <button v-if="saleProducts.length > 2" class="home-sale-arrow home-sale-prev" type="button" aria-label="Previous sale products" @click="saleProductIndex = (saleProductIndex - 1 + saleProducts.length) % saleProducts.length">‹</button>
          <div class="home-sale-products">
            <article v-for="product in visibleSaleProducts" :key="product.id" class="home-sale-product">
              <RouterLink class="home-sale-product-image" :to="`/product/${product.slug}`">
                <img :src="product.primary_image || product.images?.[0]?.image_path || '/images/products/placeholder.svg'" :alt="product.name" loading="lazy">
                <span>SALE!</span>
              </RouterLink>
              <RouterLink class="home-sale-product-name" :to="`/product/${product.slug}`">{{ product.name }}</RouterLink>
              <p class="home-sale-price"><strong>{{ shop.moneyBoth(product.effective_price) }}</strong><s v-if="product.sale_price">{{ shop.moneyBoth(product.price) }}</s></p>
              <p v-if="productColor(product)" class="home-sale-colors"><i :style="{ backgroundColor: productColorSwatch(product) }"></i>{{ productColor(product) }}</p>
            </article>
          </div>
          <button v-if="saleProducts.length > 2" class="home-sale-arrow home-sale-next" type="button" aria-label="Next sale products" @click="saleProductIndex = (saleProductIndex + 1) % saleProducts.length">›</button>
        </div>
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

    <section class="home-wording-marquee" :aria-label="content.marquee_text || 'Find a fit for everyone'">
      <div class="home-wording-track" aria-hidden="true">
        <div class="home-wording-group">
          <span>{{ content.marquee_text || 'Find a fit for everyone' }}</span><i aria-hidden="true"></i>
          <span>{{ content.marquee_text || 'Find a fit for everyone' }}</span><i aria-hidden="true"></i>
        </div>
        <div class="home-wording-group" aria-hidden="true">
          <span>{{ content.marquee_text || 'Find a fit for everyone' }}</span><i></i>
          <span>{{ content.marquee_text || 'Find a fit for everyone' }}</span><i></i>
        </div>
      </div>
    </section>

    <section v-if="brandCards.length" class="home-brand-collections" data-reveal>
      <h2>{{ content.brand_title || 'SHOP BY BRAND' }}</h2>
      <div class="home-brand-collection-grid">
        <RouterLink v-for="(card, index) in brandCards.slice(0, 8)" :key="`${card.label}-${index}`" class="home-brand-collection-card" data-reveal :to="card.url || '/shop'" :aria-label="`Shop ${card.label || 'brand'}`">
          <img v-if="card.image" class="home-brand-collection-image" :src="card.image" :alt="''" loading="lazy">
          <img class="home-brand-collection-logo" :src="card.logo" :alt="card.label || 'Brand logo'" loading="lazy">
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

    <section v-if="arrivals.length || justLandedProducts.length || justLandedLoading" class="home-section home-new-arrivals" data-reveal>
      <div class="home-section-heading">
        <div><p class="home-eyebrow">{{ content.new_arrivals_eyebrow || 'Fresh on the shelves' }}</p><h2>{{ content.new_arrivals_title || 'Just landed' }}</h2></div>
        <RouterLink class="home-view-link" :to="content.new_arrivals_url || '/shop?sort=newest'">{{ content.new_arrivals_link || 'See new arrivals' }} <span aria-hidden="true">↗</span></RouterLink>
      </div>
      <nav class="home-arrivals-tabs" aria-label="Just landed categories">
        <button v-for="tab in justLandedTabs" :key="tab" type="button" :class="{ active: activeJustLandedTab === tab }" :aria-pressed="activeJustLandedTab === tab" @click="activeJustLandedTab = tab">
          <span v-if="tab === 'For You'" aria-hidden="true">✦</span>{{ tab }}
        </button>
      </nav>
      <div v-if="justLandedLoading" class="home-product-rail"><p class="home-arrivals-status">Loading products…</p></div>
      <div v-else-if="justLandedProducts.length" class="home-product-rail"><ProductCard v-for="product in justLandedProducts" :key="product.id" :product="product" compact badge-label="New" /></div>
      <p v-else class="home-arrivals-status">No products found in this category.</p>
    </section>

    <section class="home-closing-banner" data-reveal :style="{ '--closing-image': `url('${content.closing_image || heroImage}')` }">
      <div><p class="home-eyebrow">{{ content.closing_eyebrow || 'A new perspective on performance' }}</p><h2>{{ content.closing_title || 'Move through your own way.' }}</h2><RouterLink class="home-button home-button-dark" :to="content.closing_button_url || '/category/activewear'">{{ content.closing_button_text || 'Shop activewear' }} <span aria-hidden="true">↗</span></RouterLink></div>
      <img v-if="content.closing_overlay_image" class="home-closing-overlay-image" :src="content.closing_overlay_image" alt="" loading="lazy">
    </section>

  </div>
  <div v-else class="home-initial-loading" role="status" aria-live="polite">
    <p v-if="homeLoadFailed">Store content could not be loaded. <button type="button" @click="loadHome">Try again</button></p>
    <p v-else>Loading store…</p>
  </div>
</template>
