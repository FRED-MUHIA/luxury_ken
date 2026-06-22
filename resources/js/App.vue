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
  { label: 'Printers', url: '/category/printers' },
  { label: 'Laptops', url: '/category/laptops' },
  { label: 'Networking', url: '/category/networking' },
]);
const supportLinks = computed(() => footer.value.support_links?.length ? footer.value.support_links : [
  { label: 'Account', url: '/account' },
  { label: 'Cart', url: '/cart' },
  { label: 'Checkout', url: '/checkout' },
]);

onMounted(async () => {
  if (!shop.siteContent) await shop.loadSiteContent().catch(() => {});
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
  link.href = favicon || '/favicon.ico';
}, { immediate: true });
</script>

<template>
  <SiteHeader />
  <main>
    <RouterView />
  </main>
  <div class="floating-contact">
    <a class="float-whatsapp" :href="footer.whatsapp_url || 'https://wa.me/254700123456'" title="WhatsApp CORELIX"><i class="fa-brands fa-whatsapp"></i></a>
  </div>
  <footer class="footer">
    <div class="container grid gap-8 py-10 md:grid-cols-4">
      <div>
        <div class="brand text-white">
          <img v-if="header.logo" class="footer-logo" :src="header.logo" alt="CORELIX">
          <template v-else><span class="brand-mark">CX</span><span class="brand-word"><strong><span>CORE</span><em>LIX</em></strong><small>{{ footer.tagline || 'office solutions' }}</small></span></template>
        </div>
        <p class="mt-4 text-sm text-slate-300">{{ footer.description || 'Printers, computers, laptops, networking, storage, gaming accessories and office electronics for teams that need dependable gear.' }}</p>
      </div>
      <div><h4>{{ footer.shop_title || 'Shop' }}</h4><RouterLink v-for="link in shopLinks" :key="`${link.label}-${link.url}`" :to="link.url">{{ link.label }}</RouterLink></div>
      <div><h4>{{ footer.support_title || 'Support' }}</h4><RouterLink v-for="link in supportLinks" :key="`${link.label}-${link.url}`" :to="link.url">{{ link.label }}</RouterLink></div>
      <div><h4>{{ footer.newsletter_title || 'Newsletter' }}</h4><form class="newsletter"><input type="email" :placeholder="footer.newsletter_placeholder || 'Email address'"><button><i class="fa-solid fa-paper-plane"></i></button></form></div>
    </div>
  </footer>
</template>
