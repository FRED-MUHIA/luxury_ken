<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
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
  { label: 'Shop', url: '/shop', icon: 'fa-solid fa-store', dropdown: false },
  { label: 'Printers', url: '/category/printers', icon: 'fa-solid fa-print', dropdown: true },
  { label: 'Laptops', url: '/category/laptops', icon: 'fa-solid fa-laptop', dropdown: true },
  { label: 'Desktops', url: '/category/desktops', icon: 'fa-solid fa-desktop', dropdown: true },
  { label: 'Monitors', url: '/category/monitors', icon: 'fa-solid fa-tv', dropdown: false },
  { label: 'Accessories', url: '/category/accessories', icon: 'fa-solid fa-keyboard', dropdown: true },
  { label: 'Networking', url: '/category/networking', icon: 'fa-solid fa-network-wired', dropdown: false },
  { label: 'Storage', url: '/category/storage', icon: 'fa-solid fa-hard-drive', dropdown: false },
  { label: 'Toners & Ink', url: '/category/printer-consumables', icon: 'fa-solid fa-fill-drip', dropdown: false },
];

onMounted(async () => {
  await Promise.all([shop.loadMeta(), shop.loadCart(), shop.loadSiteContent()]);
  await loadNavProducts();
});

const headerContent = computed(() => shop.siteContent?.header || {});
const phoneHref = computed(() => `tel:${(headerContent.value.phone || '+254700123456').replace(/\D/g, '')}`);
const navLinks = computed(() => headerContent.value.nav_links?.length ? headerContent.value.nav_links : fallbackNav);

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
  <header class="sticky top-0 z-40 border-b border-slate-200 bg-white">
    <div class="topbar">
      <strong>{{ headerContent.topbar_text || 'Official CORELIX Store - Bihi Towers' }}</strong>
      <a :href="phoneHref">{{ headerContent.phone_label || 'Call Us:' }}</a>
      <span>{{ headerContent.phone || '+254 700 123 456' }}</span>
    </div>
    <div class="container header-main">
      <RouterLink to="/" class="brand">
        <img v-if="headerContent.logo" class="brand-logo" :src="headerContent.logo" alt="CORELIX">
        <template v-else>
          <span class="brand-mark">CX</span>
          <span class="brand-word"><strong><span>CORE</span><em>LIX</em></strong><small>{{ headerContent.tagline || 'Office Solutions' }}</small></span>
        </template>
      </RouterLink>
      <form class="search-wrap" @submit.prevent="search">
        <select v-model="category" aria-label="Search category">
          <option value="">All categories</option>
          <option v-for="item in shop.categories" :key="item.id" :value="item.slug">{{ item.name }}</option>
        </select>
        <input v-model="q" type="search" :placeholder="headerContent.search_placeholder || 'Search printers, laptops, SKU, brand...'" autocomplete="off">
        <button type="submit" title="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
        <div v-if="suggestions.length" class="suggestions">
          <RouterLink v-for="item in suggestions" :key="item.id" :to="`/product/${item.slug}`" @click="suggestions = []">
            <img :src="item.primary_image || item.images?.[0]?.image_path" :alt="item.name">
            <span>{{ item.name }}<small>{{ item.sku }}</small></span>
            <strong>{{ shop.money(item.effective_price) }}</strong>
          </RouterLink>
        </div>
      </form>
      <div class="header-actions">
        <RouterLink class="signin-block" :to="shop.isAdmin ? '/admin' : '/account'">
          <i class="fa-regular fa-user"></i>
          <span><small>Welcome</small><strong>{{ shop.user ? shop.user.name.split(' ')[0] : 'Sign in / Register' }}</strong></span>
        </RouterLink>
        <RouterLink class="icon-link" to="/wishlist" title="Wishlist"><i class="fa-regular fa-heart"></i></RouterLink>
        <RouterLink class="cart-link" to="/cart"><i class="fa-solid fa-bag-shopping"></i><span>{{ shop.cartCount }}</span></RouterLink>
      </div>
    </div>
    <nav class="navline">
      <div v-for="link in navLinks" :key="`${link.label}-${link.url}`" class="nav-item" ref="navItems" @mouseenter="onNavEnter($event, link.label)">
        <RouterLink class="nav-parent" :to="link.url">
          <i :class="link.icon || 'fa-solid fa-circle'"></i> {{ link.label }} <i v-if="link.dropdown && (navProducts[categorySlugFromUrl(link.url)] || []).length" class="fa-solid fa-chevron-down"></i>
        </RouterLink>
        <div v-if="link.dropdown && (navProducts[categorySlugFromUrl(link.url)] || []).length" class="nav-dropdown" :style="dropdownStyle(link.label)">
          <RouterLink v-for="product in navProducts[categorySlugFromUrl(link.url)]" :key="product.id" :to="`/product/${product.slug}`" class="nav-product">
            <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name" loading="lazy">
            <span>
              <strong>{{ product.name }}</strong>
              <small>{{ product.sku }} · {{ shop.money(product.effective_price) }}</small>
            </span>
          </RouterLink>
          <RouterLink class="nav-view-all" :to="link.url">View all {{ link.label }}</RouterLink>
        </div>
      </div>
    </nav>
  </header>
</template>
