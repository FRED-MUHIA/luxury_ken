<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue';
import SiteHeader from './components/SiteHeader.vue';
import { onStorefrontUpdate } from './storefrontSync';
import { useShopStore } from './stores/shop';

const shop = useShopStore();
let stopStorefrontSync;
const header = computed(() => shop.siteContent?.header || {});
const footer = computed(() => shop.siteContent?.footer || {});
const shopLinks = computed(() => footer.value.shop_links?.length ? footer.value.shop_links : [
  { label: 'Women', url: '/category/women' },
  { label: 'Men', url: '/category/men' },
  { label: 'Activewear', url: '/category/activewear' },
]);
const supportLinks = computed(() => footer.value.support_links?.length ? footer.value.support_links : [
  { label: 'Account', url: '/account' },
  { label: 'Cart', url: '/cart' },
  { label: 'Checkout', url: '/checkout' },
]);

onMounted(async () => {
  await Promise.all([
    shop.siteContent ? Promise.resolve() : shop.loadSiteContent(),
    shop.categories.length ? Promise.resolve() : shop.loadMeta(),
  ]).catch(() => {});
  stopStorefrontSync = onStorefrontUpdate(() => Promise.all([
    shop.loadSiteContent(),
    shop.loadMeta(),
  ]).catch(() => {}));
});

onUnmounted(() => stopStorefrontSync?.());

watch(() => header.value.favicon, (favicon) => {
  let link = document.querySelector('link[rel="icon"]');
  if (!link) {
    link = document.createElement('link');
    link.rel = 'icon';
    document.head.appendChild(link);
  }
  link.href = favicon || '/favicon.svg';
}, { immediate: true });
</script>

<template>
  <SiteHeader v-if="shop.siteContent" />
  <main>
    <RouterView />
  </main>
  <div v-if="shop.siteContent" class="floating-contact">
    <a class="float-whatsapp" :href="footer.whatsapp_url || 'https://wa.me/254700123456'" title="WhatsApp LUXURY"><i class="fa-brands fa-whatsapp"></i></a>
  </div>
  <footer v-if="shop.siteContent" class="footer">
    <div class="container grid gap-8 py-10 md:grid-cols-4">
      <div>
        <div class="brand text-white">
          <img v-if="footer.logo || header.logo" class="footer-logo" :src="footer.logo || header.logo" alt="LUXURY">
          <template v-else><span class="brand-mark">L</span><span class="brand-word"><strong><span>LUX</span><em>URY</em></strong><small>{{ footer.tagline || 'modern essentials' }}</small></span></template>
        </div>
        <p class="mt-4 text-sm text-slate-300">{{ footer.description || 'Comfortable layers and considered active essentials, made for the everyday.' }}</p>
      </div>
      <div><h4>{{ footer.shop_title || 'Shop' }}</h4><RouterLink v-for="link in shopLinks" :key="`${link.label}-${link.url}`" :to="link.url">{{ link.label }}</RouterLink></div>
      <div><h4>{{ footer.support_title || 'Support' }}</h4><RouterLink v-for="link in supportLinks" :key="`${link.label}-${link.url}`" :to="link.url">{{ link.label }}</RouterLink></div>
      <div><h4>{{ footer.newsletter_title || 'Newsletter' }}</h4><form class="newsletter"><input type="email" :placeholder="footer.newsletter_placeholder || 'Email address'"><button><i class="fa-solid fa-paper-plane"></i></button></form></div>
    </div>
    <div class="footer-legal">
      <span>© {{ new Date().getFullYear() }} {{ footer.copyright_text || 'LUXURY. All rights reserved.' }}</span>
      <a v-if="footer.powered_by_url" :href="footer.powered_by_url" target="_blank" rel="noopener noreferrer">{{ footer.powered_by_text || 'Powered by LUXURY' }}</a>
      <span v-else>{{ footer.powered_by_text || 'Powered by LUXURY' }}</span>
    </div>
  </footer>
</template>
