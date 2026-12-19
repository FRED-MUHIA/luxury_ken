<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import api from '../api';
import { useShopStore } from '../stores/shop';

const shop = useShopStore();
const router = useRouter();
const q = ref('');
const category = ref('');
const suggestions = ref([]);
const navProducts = ref({});
const dropdownPos = reactive({ top: 'auto', left: 'auto', width: 'auto' });
let timer;
const fallbackNav = [
  { label: 'New', url: '/shop?sort=newest', icon: 'fa-solid fa-sparkles', dropdown: false },
  { label: 'Women', url: '/category/women', icon: 'fa-solid fa-person-dress', dropdown: false },
  { label: 'Men', url: '/category/men', icon: 'fa-solid fa-person', dropdown: false },
  { label: 'Accessories', url: '/category/accessories', icon: 'fa-solid fa-bag-shopping', dropdown: false },
  { label: 'Gifting', url: '/category/accessories', icon: 'fa-solid fa-gift', dropdown: false },
  { label: 'Explore', url: '/shop', icon: 'fa-solid fa-compass', dropdown: false },
];

onMounted(async () => {
  await Promise.all([shop.loadCart(), shop.loadSiteContent()]);
  await loadNavProducts();
});

const headerContent = computed(() => shop.siteContent?.header || {});
const promoText = computed(() => headerContent.value.topbar_text || 'New season essentials, made for movement.');
const phoneHref = computed(() => `tel:${(headerContent.value.phone || '+254700123456').replace(/\D/g, '')}`);
const navLinks = computed(() => {
  const links = headerContent.value.nav_links?.length ? [...headerContent.value.nav_links] : [...fallbackNav];
  if (!links.some((link) => link.label?.trim().toLowerCase() === 'shop')) {
    links.splice(1, 0, { label: 'Shop', url: '/shop', icon: 'fa-solid fa-bag-shopping', dropdown: true });
  }
  if (!links.some((link) => link.url?.split('?')[0] === '/categories' || ['categories', 'all categories'].includes(link.label?.trim().toLowerCase()))) {
    const shopIndex = links.findIndex((link) => link.label?.trim().toLowerCase() === 'shop');
    links.splice(shopIndex + 1, 0, { label: 'All Categories', url: '/categories', icon: 'fa-solid fa-layer-group', dropdown: false });
  }
  return links;
});
const utilityLinks = computed(() => (headerContent.value.utility_links?.length ? headerContent.value.utility_links : [
  { label: 'Sign Up', url: '/account' },
  { label: headerContent.value.phone_label || 'Talk to our team', url: phoneHref.value },
  { label: 'Gift Guide', url: '/category/accessories' },
]).map((link) => link.url?.startsWith('tel:')
  ? { ...link, label: headerContent.value.phone_label || link.label, url: phoneHref.value }
  : link));

function categorySlugFromUrl(url = '') {
  const match = url.match(/\/category\/([^/?#]+)/);
  return match?.[1] || '';
}

function hasMegaMenu(link) {
  return Boolean(link.dropdown || link.label?.trim().toLowerCase() === 'shop');
}

function isShopLink(link) {
  return link.label?.trim().toLowerCase() === 'shop';
}

async function loadNavProducts() {
  const dropdownLinks = navLinks.value.filter(hasMegaMenu);

  const responses = await Promise.all(dropdownLinks.map(async (link) => {
    const slug = categorySlugFromUrl(link.url);
    const params = { per_page: 5, sort: 'popular' };
    if (slug) params.category = slug;
    const { data } = await api.get('/products', { params });
    return [slug || link.url, data.data || []];
  }));

  navProducts.value = Object.fromEntries(responses);
}

watch(navLinks, loadNavProducts, { deep: true });

watch(q, (value) => {
  clearTimeout(timer);
  if (value.length < 2) {
    suggestions.value = [];
    return;
  }
  timer = setTimeout(async () => {
    suggestions.value = (await api.get('/search/suggestions', { params: { q: value } })).data;
  }, 220);
});

onUnmounted(() => {
  clearTimeout(timer);
});

function search() {
  router.push({ path: category.value ? `/category/${category.value}` : '/shop', query: q.value ? { q: q.value } : {} });
  suggestions.value = [];
}

function onNavEnter(event, label) {
  if (window.innerWidth > 900) return;
  const rect = event.currentTarget.getBoundingClientRect();
  const width = Math.min(Math.max(rect.width, 320), window.innerWidth - 24);
  dropdownPos.top = `${rect.bottom}px`;
  dropdownPos.left = `${Math.min(Math.max(rect.left, 12), window.innerWidth - width - 12)}px`;
  dropdownPos.width = `${width}px`;
}

function dropdownStyle(label) {
  return window.innerWidth <= 900 ? { top: dropdownPos.top, left: dropdownPos.left, width: dropdownPos.width } : {};
}
</script>

<template>
  <header class="store-header">
    <div class="store-promo-bar">
      <div class="store-promo-track" aria-label="Store announcements">
        <div v-for="copy in 2" :key="copy" class="store-promo-group" :aria-hidden="copy === 2 ? 'true' : undefined" :inert="copy === 2">
          <span class="store-promo-message">{{ promoText }}</span>
          <template v-for="(link, index) in utilityLinks" :key="`${copy}-${link.label}-${index}`">
            <RouterLink v-if="link.url?.startsWith('/')" :to="link.url">{{ link.label }}</RouterLink>
            <a v-else :href="link.url">{{ link.label }}</a>
          </template>
        </div>
      </div>
    </div>
    <div class="store-header-main">
      <RouterLink to="/" class="brand store-brand">
        <img v-if="headerContent.logo" class="brand-logo" :src="headerContent.logo" alt="LUXURY">
        <template v-else>
          <span class="brand-mark" aria-hidden="true"></span>
          <span class="brand-word"><strong>LUXURY</strong></span>
        </template>
      </RouterLink>
      <nav class="navline store-nav">
        <div v-for="link in navLinks" :key="`${link.label}-${link.url}`" class="nav-item" @mouseenter="onNavEnter($event, link.label)">
          <RouterLink class="nav-parent" :to="link.url">
            {{ link.label }} <i v-if="hasMegaMenu(link) && (navProducts[categorySlugFromUrl(link.url) || link.url] || []).length" class="fa-solid fa-chevron-down"></i>
          </RouterLink>
          <div v-if="hasMegaMenu(link) && (navProducts[categorySlugFromUrl(link.url) || link.url] || []).length" class="nav-dropdown" :class="{ 'shop-mega-menu': isShopLink(link) }" :style="dropdownStyle(link.label)">
            <div v-if="isShopLink(link)" class="shop-mega-layout">
              <div class="shop-mega-column">
                <h3>Categories</h3>
                <RouterLink v-for="item in shop.categories.slice(0, 8)" :key="item.id" :to="`/category/${item.slug}`">{{ item.name }}</RouterLink>
              </div>
              <div class="shop-mega-column">
                <h3>{{ shop.siteContent?.home?.best_sellers_title || 'Trending styles' }}</h3>
                <RouterLink v-for="product in navProducts[link.url]" :key="product.id" :to="`/product/${product.slug}`">{{ product.name }} <small>{{ shop.moneyBoth(product.effective_price) }}</small></RouterLink>
              </div>
              <div class="shop-mega-column">
                <h3>{{ link.label }}</h3>
                <RouterLink v-for="item in navLinks.filter((navLink) => !isShopLink(navLink))" :key="`${item.label}-${item.url}`" :to="item.url">{{ item.label }}</RouterLink>
              </div>
              <RouterLink v-if="navProducts[link.url]?.[0]" class="shop-mega-feature" :to="`/product/${navProducts[link.url][0].slug}`">
                <img :src="navProducts[link.url][0].primary_image || navProducts[link.url][0].images?.[0]?.image_path" :alt="navProducts[link.url][0].name" loading="lazy">
                <span><strong>{{ navProducts[link.url][0].name }}</strong><small>{{ shop.moneyBoth(navProducts[link.url][0].effective_price) }}</small></span>
              </RouterLink>
              <RouterLink class="nav-view-all" :to="link.url">View all {{ link.label }}</RouterLink>
            </div>
            <template v-else>
              <RouterLink v-for="product in navProducts[categorySlugFromUrl(link.url) || link.url]" :key="product.id" :to="`/product/${product.slug}`" class="nav-product">
                <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name" loading="lazy">
                <span><strong>{{ product.name }}</strong><small>{{ product.sku }} · {{ shop.money(product.effective_price) }}</small></span>
              </RouterLink>
              <RouterLink class="nav-view-all" :to="link.url">View all {{ link.label }}</RouterLink>
            </template>
          </div>
        </div>
      </nav>
      <form class="search-wrap" @submit.prevent="search">
        <select v-model="category" aria-label="Search category">
          <option value="">All categories</option>
          <option v-for="item in shop.categories" :key="item.id" :value="item.slug">{{ item.name }}</option>
        </select>
        <input v-model="q" type="search" :placeholder="headerContent.search_placeholder || 'Search clothing, color, style...'" autocomplete="off">
        <button type="submit" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
        <div v-if="suggestions.length" class="suggestions">
          <RouterLink v-for="item in suggestions" :key="item.id" :to="`/product/${item.slug}`" @click="suggestions = []">
            <img :src="item.primary_image || item.images?.[0]?.image_path" :alt="item.name">
            <span>{{ item.name }}<small>{{ item.sku }}</small></span>
            <strong>{{ shop.moneyBoth(item.effective_price) }}</strong>
          </RouterLink>
        </div>
      </form>
      <div class="header-actions store-actions">
        <RouterLink class="store-account" :to="shop.isAdmin ? '/admin' : '/account'" :title="shop.user ? shop.user.name : 'My account'">
          <i class="fa-regular fa-user"></i><span>{{ shop.user ? shop.user.name.split(' ')[0] : 'Account' }}</span>
        </RouterLink>
        <RouterLink class="icon-link" to="/wishlist" title="Wishlist"><i class="fa-regular fa-heart"></i></RouterLink>
        <RouterLink class="cart-link" to="/cart" title="Shopping bag"><i class="fa-solid fa-bag-shopping"></i><span>{{ shop.cartCount }}</span></RouterLink>
      </div>
    </div>
  </header>
</template>
