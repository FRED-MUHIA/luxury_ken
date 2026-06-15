<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../api';
import ProductCard from '../components/ProductCard.vue';

const fallbackProducts = [
  {
    id: 'fallback-printer',
    name: 'HP LaserJet Pro Office Bundle',
    slug: 'hp-laserjet-pro-office-bundle',
    sku: 'CORELIX-PRINT',
    primary_image: 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?auto=format&fit=crop&w=900&q=80',
    brand: { name: 'HP' },
    price: 74500,
    sale_price: 68900,
    effective_price: 68900,
    discount_percent: 8,
    stock_quantity: 12,
    stock_status: 'In stock',
    average_rating: 4.8,
  },
  {
    id: 'fallback-laptop',
    name: 'Business Laptop Setup Package',
    slug: 'business-laptop-setup-package',
    sku: 'CORELIX-LAPTOP',
    primary_image: 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=900&q=80',
    brand: { name: 'Dell' },
    price: 148000,
    sale_price: 139500,
    effective_price: 139500,
    discount_percent: 6,
    stock_quantity: 8,
    stock_status: 'In stock',
    average_rating: 4.7,
  },
  {
    id: 'fallback-network',
    name: 'Office Networking Starter Kit',
    slug: 'office-networking-starter-kit',
    sku: 'CORELIX-NET',
    primary_image: 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=900&q=80',
    brand: { name: 'TP-Link' },
    price: 41500,
    sale_price: 37900,
    effective_price: 37900,
    discount_percent: 9,
    stock_quantity: 15,
    stock_status: 'In stock',
    average_rating: 4.6,
  },
  {
    id: 'fallback-toner',
    name: 'Printer Consumables Restock Pack',
    slug: 'printer-consumables-restock-pack',
    sku: 'CORELIX-TONER',
    primary_image: 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=900&q=80',
    brand: { name: 'Canon' },
    price: 18500,
    sale_price: 16900,
    effective_price: 16900,
    discount_percent: 9,
    stock_quantity: 24,
    stock_status: 'In stock',
    average_rating: 4.5,
  },
];

const fallbackData = {
  banners: [
    {
      id: 'fallback-hero-printers',
      title: 'Office Print Week',
      image: 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?auto=format&fit=crop&w=1600&q=85',
      button_text: 'Shop printers',
      button_url: '/category/printers',
    },
    {
      id: 'fallback-hero-laptops',
      title: 'Business Laptop Deals',
      image: 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1600&q=85',
      button_text: 'Explore laptops',
      button_url: '/category/laptops',
    },
    {
      id: 'fallback-hero-network',
      title: 'Network The Whole Office',
      image: 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=1600&q=85',
      button_text: 'Build network',
      button_url: '/category/networking',
    },
  ],
  categories: [
    { id: 'fallback-cat-printers', name: 'Printers', slug: 'printers', image: 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?auto=format&fit=crop&w=700&q=80', products_count: 16 },
    { id: 'fallback-cat-laptops', name: 'Laptops', slug: 'laptops', image: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=700&q=80', products_count: 24 },
    { id: 'fallback-cat-networking', name: 'Networking', slug: 'networking', image: 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?auto=format&fit=crop&w=700&q=80', products_count: 12 },
    { id: 'fallback-cat-consumables', name: 'Toners & Ink', slug: 'printer-consumables', image: 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=700&q=80', products_count: 18 },
  ],
  best_sellers: fallbackProducts,
  new_arrivals: fallbackProducts,
  special_offers: [],
  brands: [
    { id: 'fallback-brand-hp', name: 'HP', slug: 'hp', logo: 'https://cdn.simpleicons.org/hp/0096D6' },
    { id: 'fallback-brand-dell', name: 'Dell', slug: 'dell', logo: 'https://cdn.simpleicons.org/dell/0672CB' },
    { id: 'fallback-brand-canon', name: 'Canon', slug: 'canon', logo: 'https://cdn.simpleicons.org/canon/CC0000' },
    { id: 'fallback-brand-epson', name: 'Epson', slug: 'epson', logo: 'https://cdn.simpleicons.org/epson/003399' },
  ],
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

onMounted(async () => {
  try {
    data.value = withFallbacks((await api.get('/home')).data);
    activeSlide.value = 0;
  } catch (error) {
    console.error('Unable to load homepage API data. Showing storefront fallback content.', error);
    data.value = withFallbacks();
  }

  setInterval(() => {
    if (data.value.banners.length) activeSlide.value = (activeSlide.value + 1) % data.value.banners.length;
  }, 5000);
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
      <div class="container hero-content">
        <div class="hero-copy">
          <h1>{{ data.banners[activeSlide].title }}</h1>
          <h2>{{ content.hero_subtitle || 'BIHI TOWERS' }}</h2>
          <p v-for="line in (content.hero_address || 'along Moi Avenue,\n5th Floor, Shop. No.9').split('\n')" :key="line">{{ line }}</p>
          <p>{{ content.hero_phone_label || 'Call Us/Whatsapp Us:' }}<br><strong>{{ data.content?.header?.phone || '+254 700 123 456' }}</strong></p>
          <RouterLink :to="data.banners[activeSlide].button_url || '/shop'" class="hero-btn">{{ data.banners[activeSlide].button_text || content.hero_button_text || 'Shop now' }}</RouterLink>
        </div>
        <div class="hero-products" aria-hidden="true">
          <img :src="data.banners[activeSlide].image" :alt="data.banners[activeSlide].title">
          <div v-for="(feature, index) in content.hero_features" :key="feature.label" class="device-card" :class="heroFeatureClasses[index] || 'printer'">
            <i :class="feature.icon"></i><span>{{ feature.label }}</span>
          </div>
        </div>
      </div>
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
  <section class="band">
    <div class="container">
      <div class="section-head"><h2>{{ content.offers_title || 'Special Offers' }}</h2><span>{{ content.offers_label || 'Countdown promotions' }}</span></div>
      <div class="offer-grid">
        <article v-for="offer in data.special_offers" :key="offer.id" class="offer-card">
          <img :src="offer.product.primary_image" :alt="offer.product.name">
          <div><p>Ends {{ new Date(offer.ends_at).toLocaleDateString() }}</p><h3>{{ offer.product.name }}</h3><RouterLink :to="`/product/${offer.product.slug}`">Claim offer</RouterLink></div>
        </article>
      </div>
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
