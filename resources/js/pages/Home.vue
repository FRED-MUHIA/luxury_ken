<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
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
const activeSlide = ref(0);
const content = computed(() => data.value.content?.home || {});
const currentBanner = computed(() => data.value.banners[activeSlide.value] || null);
const heroImage = computed(() => currentBanner.value?.image || '/images/banners/luxury-apparel-hero.jpg');
const bestSellers = computed(() => data.value.best_sellers.slice(0, 5));
const arrivals = computed(() => data.value.new_arrivals.slice(0, 5));
const featuredCategories = computed(() => data.value.categories.slice(0, 8));
const editorialCategories = computed(() => data.value.categories.slice(0, 2));
let rotationTimer;
let stopStorefrontSync;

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

onMounted(async () => {
  await loadHome();
  stopStorefrontSync = onStorefrontUpdate(loadHome);
  rotationTimer = setInterval(() => {
    if (data.value.banners.length > 1) setSlide(activeSlide.value + 1);
  }, 7000);
});

onUnmounted(() => {
  clearInterval(rotationTimer);
  stopStorefrontSync?.();
});
</script>

<template>
  <div class="store-home">
    <section class="home-hero" :style="{ '--hero-image': `url('${heroImage}')` }">
      <div class="home-hero-shade"></div>
      <div class="home-hero-copy">
        <p class="home-eyebrow">{{ currentBanner?.subtitle || 'Made to move with you' }}</p>
        <h1>{{ currentBanner?.title || content.hero_title || 'All about feeling good.' }}</h1>
        <p class="home-hero-description">{{ content.hero_description || 'Soft layers, considered fits and versatile essentials for wherever the day takes you.' }}</p>
        <div class="home-hero-actions">
          <RouterLink class="home-button home-button-light" :to="currentBanner?.button_url || '/shop'">{{ currentBanner?.button_text || content.hero_button_text || 'Shop the collection' }}</RouterLink>
          <RouterLink class="home-text-link" to="/shop">Explore the collection <span aria-hidden="true">↗</span></RouterLink>
        </div>
      </div>
      <div v-if="data.banners.length > 1" class="home-hero-controls" aria-label="Campaign slides">
        <button aria-label="Previous campaign" @click="setSlide(activeSlide - 1)">‹</button>
        <button v-for="(_, index) in data.banners" :key="index" class="home-hero-dot" :class="{ active: index === activeSlide }" :aria-label="`Show campaign ${index + 1}`" @click="setSlide(index)"></button>
        <button aria-label="Next campaign" @click="setSlide(activeSlide + 1)">›</button>
      </div>
      <span class="home-hero-index">LUXURY&nbsp; / &nbsp;{{ String(activeSlide + 1).padStart(2, '0') }}</span>
    </section>

    <div class="home-promise-bar">
      <span><i class="fa-solid fa-truck-fast"></i> Delivery across Kenya</span>
      <span><i class="fa-solid fa-leaf"></i> Comfort in every layer</span>
      <span><i class="fa-solid fa-shirt"></i> Easy layers for every day</span>
    </div>

    <section v-if="bestSellers.length" class="home-section home-trending">
      <div class="home-section-heading">
        <div><p class="home-eyebrow">The pieces you keep reaching for</p><h2>{{ content.best_sellers_title || 'Trending styles' }}</h2></div>
        <RouterLink class="home-view-link" to="/shop?sort=best_selling">Shop all <span aria-hidden="true">↗</span></RouterLink>
      </div>
      <div class="home-product-rail"><ProductCard v-for="product in bestSellers" :key="product.id" :product="product" /></div>
    </section>

    <section class="home-gift-banner" aria-label="The seasonal gift edit">
      <img :src="'/images/banners/luxury-apparel-gift.jpg'" alt="A folded forest green layer with a canvas tote and pouch" loading="lazy">
      <div class="home-gift-copy">
        <p class="home-eyebrow">The seasonal gift edit</p>
        <h2>Good things<br>to give.</h2>
        <p>Comfortable favorites for everyone on your list.</p>
        <RouterLink class="home-button home-button-dark" to="/category/accessories">Explore gift ideas <span aria-hidden="true">↗</span></RouterLink>
      </div>
    </section>

    <section v-if="editorialCategories.length" class="home-editorial-grid">
      <RouterLink v-for="(category, index) in editorialCategories" :key="category.id" :to="`/category/${category.slug}`" class="home-editorial-card" :class="`editorial-${index + 1}`">
        <img :src="category.image || '/images/products/placeholder.svg'" :alt="category.name" loading="lazy">
        <span class="home-editorial-overlay"></span>
        <div><p class="home-eyebrow">{{ index === 0 ? 'Made for your everyday' : 'Comfort, wherever you go' }}</p><h2>{{ category.name }}</h2><span class="home-editorial-link">Explore collection&nbsp; ↗</span></div>
      </RouterLink>
    </section>

    <section v-if="featuredCategories.length" class="home-section home-categories">
      <div class="home-section-heading">
        <div><p class="home-eyebrow">Find your next favourite</p><h2>{{ content.featured_categories_title || 'Explore by category' }}</h2></div>
        <RouterLink class="home-view-link" to="/shop">All categories <span aria-hidden="true">↗</span></RouterLink>
      </div>
      <div class="home-category-rail">
        <RouterLink v-for="category in featuredCategories" :key="category.id" :to="`/category/${category.slug}`" class="home-category-card">
          <div class="home-category-image"><img :src="category.image || '/images/products/placeholder.svg'" :alt="category.name" loading="lazy"></div>
          <div><h3>{{ category.name }}</h3><span>{{ category.products_count }} products <span aria-hidden="true">↗</span></span></div>
        </RouterLink>
      </div>
    </section>

    <section v-if="data.special_offers.length" class="home-section home-offers">
      <div class="home-section-heading">
        <div><p class="home-eyebrow">Worth a closer look</p><h2>{{ content.offers_title || 'Current offers' }}</h2></div>
        <RouterLink class="home-view-link" to="/shop">Shop everything <span aria-hidden="true">↗</span></RouterLink>
      </div>
      <div class="home-offer-grid">
        <a v-for="offer in data.special_offers" :key="offer.id" class="home-offer-card" :href="offer.link_url || '/shop'" :aria-label="offer.title">
          <img :src="offer.image" :alt="offer.title" loading="lazy">
          <span class="home-offer-arrow" aria-hidden="true">↗</span>
        </a>
      </div>
    </section>

    <section v-if="arrivals.length" class="home-section home-new-arrivals">
      <div class="home-section-heading">
        <div><p class="home-eyebrow">Fresh on the shelves</p><h2>{{ content.new_arrivals_title || 'Just landed' }}</h2></div>
        <RouterLink class="home-view-link" to="/shop?sort=newest">See new arrivals <span aria-hidden="true">↗</span></RouterLink>
      </div>
      <div class="home-product-rail"><ProductCard v-for="product in arrivals" :key="product.id" :product="product" /></div>
    </section>

    <section class="home-closing-banner" :style="{ '--closing-image': `url('${heroImage}')` }">
      <div><p class="home-eyebrow">A new perspective on performance</p><h2>Move through<br>your own way.</h2><RouterLink class="home-button home-button-light" to="/category/activewear">Shop activewear <span aria-hidden="true">↗</span></RouterLink></div>
    </section>

    <section v-if="data.brands.length" class="home-brand-section">
      <p class="home-eyebrow">Good company</p><h2>Collections to live in</h2>
      <div class="home-brand-strip">
        <RouterLink v-for="brand in data.brands" :key="brand.id" :to="{ path: '/shop', query: { brand: brand.slug } }" class="home-brand-tile">
          <img v-if="brand.logo" :src="brand.logo" :alt="`${brand.name} logo`" loading="lazy"><span>{{ brand.name }}</span>
        </RouterLink>
      </div>
    </section>
  </div>
</template>
