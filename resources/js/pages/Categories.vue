<script setup>
import { onMounted, onUnmounted } from 'vue';
import { onStorefrontUpdate } from '../storefrontSync';
import { useShopStore } from '../stores/shop';

const shop = useShopStore();
let stopStorefrontSync;

onMounted(async () => {
  await shop.loadMeta();
  stopStorefrontSync = onStorefrontUpdate(() => shop.loadMeta());
});

onUnmounted(() => stopStorefrontSync?.());
</script>

<template>
  <main class="all-categories-page">
    <header class="all-categories-heading">
      <p>Explore LUXURY</p>
      <h1>All Categories</h1>
      <span>Find the styles and collections you’re looking for.</span>
    </header>

    <div v-if="shop.categories.length" class="all-categories-grid">
      <RouterLink v-for="category in shop.categories" :key="category.id" class="all-category-card" :to="`/category/${category.slug}`">
        <img :src="category.image || '/images/products/placeholder.svg'" :alt="category.name" loading="lazy">
        <span class="all-category-shade"></span>
        <img v-if="category.logo" class="all-category-logo" :src="category.logo" :alt="`${category.name} logo`" loading="lazy">
        <strong v-else>{{ category.name }}</strong>
        <small v-if="category.products_count">{{ category.products_count }} styles</small>
      </RouterLink>
    </div>
    <p v-else class="all-categories-empty">No categories are available yet.</p>
  </main>
</template>
