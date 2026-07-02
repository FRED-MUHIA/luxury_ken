<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import api from '../api';
import ProductCard from '../components/ProductCard.vue';
import { onStorefrontUpdate } from '../storefrontSync';

const fallbackData = {
  banners: [],
  categories: [],
  best_sellers: [],
  new_arrivals: [],
  special_offers: [],
  brands: [],
  testimonials: [],
  content: {
    header: { phone: '+254 700 123 456' },
    home: {
      hero_subtitle: 'BIHI TOWERS',
      hero_address: 'along Moi Avenue,\n5th Floor, Shop. No.9',
      hero_phone_label: 'Call Us/Whatsapp Us:',
      hero_button_text: 'Shop now',
      hero_features: [
        { label: 'Printers', icon: 'fa-solid fa-print' },
        { label: 'Laptops', icon: 'fa-solid fa-laptop' },
        { label: 'Networking', icon: 'fa-solid fa-wifi' },
        { label: 'Toners', icon: 'fa-solid fa-fill-drip' },
      ],
    },
  },
};

const withFallbacks = (payload = {}) => {
  const merged = { ...fallbackData, ...payload };
  ['banners', 'categories', 'best_sellers', 'new_arrivals', 'brands'].forEach((key) => {
    if (!Array.isArray(payload[key]) || payload[key].length === 0) {
      merged[key] = fallbackData[key];
    }
  });
  merged.special_offers = Array.isArray(payload.special_offers) ? payload.special_offers : fallbackData.special_offers;
  merged.testimonials = Array.isArray(payload.testimonials) ? payload.testimonials : fallbackData.testimonials;
  merged.content = {
    ...fallbackData.content,
    ...(payload.content || {}),
    header: { ...fallbackData.content.header, ...(payload.content?.header || {}) },
    home: { ...fallbackData.content.home, ...(payload.content?.home || {}) },
  };
  return merged;
};

const data = ref(withFallbacks());
const activeSlide = ref(0);
const content = computed(() => data.value.content?.home || {});
const heroFeatureClasses = ['printer', 'laptop', 'router', 'toner'];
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

onMounted(async () => {
  await loadHome();
  stopStorefrontSync = onStorefrontUpdate(loadHome);
  rotationTimer = setInterval(() => {
    if (data.value.banners.length) activeSlide.value = (activeSlide.value + 1) % data.value.banners.length;
  }, 7000);
});

onUnmounted(() => {
  clearInterval(rotationTimer);
  stopStorefrontSync?.();
});
</script>

<template>
  <section class="hero-shell">
    <div v-if="data.banners.length" class="hero">
      <button class="hero-arrow hero-arrow-left" @click="activeSlide = activeSlide === 0 ? data.banners.length - 1 : activeSlide - 1" title="Previous slide">
        <i class="fa-solid fa-chevron-left"></i>
      </button>
      <button class="hero-arrow hero-arrow-right" @click="activeSlide = (activeSlide + 1) % data.banners.length" title="Next slide">
        <i class="fa-solid fa-chevron-right"></i>
      </button>
      <Transition name="hero-slide" mode="out-in" appear>
        <div class="container hero-content" :key="activeSlide">
        <div class="hero-copy">
          <h1>{{ data.banners[activeSlide].title }}</h1>
          <h2>{{ data.banners[activeSlide].subtitle || content.hero_subtitle || 'BIHI TOWERS' }}</h2>
          <RouterLink :to="data.banners[activeSlide].button_url || '/shop'" class="hero-btn">{{ data.banners[activeSlide].button_text || content.hero_button_text || 'Shop now' }}</RouterLink>
        </div>
        <div class="hero-products" aria-hidden="true">
          <div class="hero-image-wrap">
            <img :src="data.banners[activeSlide].image" :alt="data.banners[activeSlide].title">
            <i class="glitter g1"></i><i class="glitter g2"></i><i class="glitter g3"></i><i class="glitter g4"></i>
            <i class="glitter g5"></i><i class="glitter g6"></i><i class="glitter g7"></i><i class="glitter g8"></i>
          </div>
          <div v-for="(feature, index) in content.hero_features" :key="feature.label" class="device-card" :class="heroFeatureClasses[index] || 'printer'">
            <i :class="feature.icon"></i><span>{{ feature.label }}</span>
          </div>
        </div>
      </div>
      </Transition>
    </div>
  </section>
  <section class="container section">
    <div class="section-head"><h2>{{ content.featured_categories_title || 'Featured Categories' }}</h2><RouterLink to="/shop">{{ content.featured_categories_link || 'View all' }}</RouterLink></div>
    <div class="category-grid">
      <RouterLink v-for="category in data.categories" :key="category.id" :to="`/category/${category.slug}`" class="category-card">
        <img :src="category.image" :alt="category.name" loading="lazy">
        <strong>{{ category.name }}</strong><span>{{ category.products_count }} products</span>
      </RouterLink>
    </div>
  </section>
  <section class="container section">
    <div class="section-head"><h2>{{ content.best_sellers_title || 'Best Selling Products' }}</h2><RouterLink to="/shop?sort=best_selling">{{ content.best_sellers_link || 'Browse deals' }}</RouterLink></div>
    <div class="product-grid"><ProductCard v-for="product in data.best_sellers" :key="product.id" :product="product" /></div>
  </section>
  <section v-if="data.special_offers.length" class="band">
    <div class="container">
      <div class="section-head"><h2>{{ content.offers_title || 'Special Offers' }}</h2><span>{{ content.offers_label || 'Countdown promotions' }}</span></div>
      <div class="offer-grid">
        <component
          :is="offer.link_url ? 'a' : 'article'"
          v-for="offer in data.special_offers"
          :key="offer.id"
          class="offer-poster"
          :href="offer.link_url || undefined"
          :aria-label="offer.link_url ? offer.title : undefined"
        >
          <img :src="offer.image" :alt="offer.title" loading="lazy">
        </component>
      </div>
    </div>
  </section>
  <section class="homepage-offer-banner" aria-label="20 percent off selected items">
    <img :src="'/images/banners/printing-offer-20-corelix.png'" alt="" aria-hidden="true" loading="lazy">
    <div class="homepage-offer-copy">
      <p>Get discounts on selected items</p>
      <h2>Big Offer</h2>
      <RouterLink class="homepage-offer-button" to="/shop">Shop Now</RouterLink>
    </div>
    <div class="homepage-offer-badge" aria-hidden="true">
      <span>Up to</span>
      <strong>20%</strong>
      <span>Off</span>
    </div>
  </section>
  <section class="container section">
    <div class="section-head"><h2>{{ content.new_arrivals_title || 'New Arrivals' }}</h2><RouterLink to="/shop?sort=newest">{{ content.new_arrivals_link || 'Newest stock' }}</RouterLink></div>
    <div class="carousel-row"><ProductCard v-for="product in data.new_arrivals" :key="product.id" :product="product" /></div>
  </section>
  <section class="container section">
    <div class="brand-strip">
      <RouterLink v-for="brand in data.brands" :key="brand.id" :to="{ path: '/shop', query: { brand: brand.slug } }" class="brand-tile">
        <img v-if="brand.logo" :src="brand.logo" :alt="`${brand.name} logo`" loading="lazy">
        <span>{{ brand.name }}</span>
      </RouterLink>
    </div>
    <div class="testimonial-grid">
      <blockquote v-for="item in data.testimonials" :key="item.id"><span>★★★★★</span><p>{{ item.message }}</p><strong>{{ item.name }}</strong><small>{{ item.company }}</small></blockquote>
    </div>
  </section>
</template>
