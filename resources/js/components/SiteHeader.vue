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
const typedPromoText = ref('');
const dropdownPos = reactive({ top: 'auto', left: 'auto', width: 'auto' });
let timer;
let promoTimer;
let promoIndex = 0;
let promoDeleting = false;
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
const navLinks = computed(() => headerContent.value.nav_links?.length ? headerContent.value.nav_links : fallbackNav);
const utilityLinks = computed(() => (headerContent.value.utility_links?.length ? headerContent.value.utility_links : [
  { label: 'Sign Up', url: '/account' },
  { label: headerContent.value.phone_label || 'Talk to our team', url: phoneHref.value },
  { label: 'Gift Guide', url: '/category/accessories' },
]).map((link) => link.url?.startsWith('tel:')
  ? { ...link, label: headerContent.value.phone_label || link.label, url: phoneHref.value }
  : link));

function typePromoText() {
  clearTimeout(promoTimer);
  const message = promoText.value;
  if (!message) return;

  if (!promoDeleting && promoIndex < message.length) {
    promoIndex += 1;
    typedPromoText.value = message.slice(0, promoIndex);
    promoTimer = setTimeout(typePromoText, 72);
  } else if (!promoDeleting) {
    promoDeleting = true;
    promoTimer = setTimeout(typePromoText, 1500);
  } else if (promoIndex > 0) {
    promoIndex -= 1;
    typedPromoText.value = message.slice(0, promoIndex);
    promoTimer = setTimeout(typePromoText, 34);
  } else {
    promoDeleting = false;
    promoTimer = setTimeout(typePromoText, 450);
  }
}

watch(promoText, () => {
  clearTimeout(promoTimer);
  promoIndex = 0;
  promoDeleting = false;
  typedPromoText.value = '';
  typePromoText();
}, { immediate: true });

function categorySlugFromUrl(url = '') {
  const match = url.match(/\/category\/([^/?#]+)/);
  return match?.[1] || '';
}

async function loadNavProducts() {
  const categoryLinks = navLinks.value
    .map((link) => ({ ...link, slug: categorySlugFromUrl(link.url) }))
    .filter((link) => link.dropdown && link.slug);

  const responses = await Promise.all(categoryLinks.map(async (link) => {
    const { data } = await api.get('/products', { params: { category: link.slug, per_page: 5, sort: 'popular' } });
    return [link.slug, data.data || []];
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
  clearTimeout(promoTimer);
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
      <span class="store-promo-message" :aria-label="promoText" aria-live="off"><span>{{ typedPromoText }}</span><i class="store-promo-cursor" aria-hidden="true"></i></span>
      <div class="store-promo-links">
        <template v-for="(link, index) in utilityLinks" :key="`${link.label}-${index}`">
          <RouterLink v-if="link.url?.startsWith('/')" :to="link.url">{{ link.label }}</RouterLink>
          <a v-else :href="link.url">{{ link.label }}</a>
        </template>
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
            {{ link.label }} <i v-if="link.dropdown && (navProducts[categorySlugFromUrl(link.url)] || []).length" class="fa-solid fa-chevron-down"></i>
          </RouterLink>
          <div v-if="link.dropdown && (navProducts[categorySlugFromUrl(link.url)] || []).length" class="nav-dropdown" :style="dropdownStyle(link.label)">
            <RouterLink v-for="product in navProducts[categorySlugFromUrl(link.url)]" :key="product.id" :to="`/product/${product.slug}`" class="nav-product">
              <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name" loading="lazy">
              <span><strong>{{ product.name }}</strong><small>{{ product.sku }} · {{ shop.money(product.effective_price) }}</small></span>
            </RouterLink>
            <RouterLink class="nav-view-all" :to="link.url">View all {{ link.label }}</RouterLink>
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
            <strong>{{ shop.money(item.effective_price) }}</strong>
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
