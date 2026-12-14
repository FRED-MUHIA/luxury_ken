<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import api from '../api';
import ProductCard from '../components/ProductCard.vue';
import { onStorefrontUpdate } from '../storefrontSync';
import { useShopStore } from '../stores/shop';

const route = useRoute();
const shop = useShopStore();
const products = ref({ data: [] });
const filters = ref({ brand: '', min_price: '', max_price: '', availability: '', rating: '', type: '', color: route.query.color || '', sort: 'newest' });
const categoryTitle = computed(() => route.params.slug
  ? route.params.slug.replaceAll('-', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
  : 'Shop All Styles');
let stopStorefrontSync;

async function load(page = 1) {
  const params = { ...filters.value, page, q: route.query.q, category: route.params.slug };
  products.value = (await api.get('/products', { params })).data;
}

onMounted(async () => {
  await shop.loadMeta();
  await load();
  stopStorefrontSync = onStorefrontUpdate(() => load(products.value.current_page || 1));
});
onUnmounted(() => stopStorefrontSync?.());
watch(() => [route.params.slug, route.query.q, route.query.color], () => {
  filters.value.color = route.query.color || '';
  load();
});
</script>

<template>
  <section class="container catalog">
    <aside class="filters">
      <h2>Filters</h2>
      <label>Collection<select v-model="filters.brand" @change="load()"><option value="">All</option><option v-for="brand in shop.brands" :value="brand.slug">{{ brand.name }}</option></select></label>
      <label>Style<input v-model="filters.type" placeholder="jacket, sweater, leggings..." @change="load()"></label>
      <label>Color<input v-model="filters.color" placeholder="green, black, oatmeal..." @change="load()"></label>
      <label>Min Price<input v-model="filters.min_price" type="number" @change="load()"></label>
      <label>Max Price<input v-model="filters.max_price" type="number" @change="load()"></label>
      <label>Availability<select v-model="filters.availability" @change="load()"><option value="">Any</option><option value="in_stock">In stock</option><option value="out_of_stock">Out of stock</option></select></label>
      <label>Rating<select v-model="filters.rating" @change="load()"><option value="">Any</option><option value="4">4 stars+</option><option value="3">3 stars+</option></select></label>
    </aside>
    <div class="catalog-main">
      <div class="section-head"><h1>{{ categoryTitle }}</h1><select v-model="filters.sort" @change="load()"><option value="newest">Newest</option><option value="price_low">Price Low to High</option><option value="price_high">Price High to Low</option><option value="best_selling">Best Selling</option><option value="popular">Popular</option></select></div>
      <div class="product-grid"><ProductCard v-for="product in products.data" :key="product.id" :product="product" /></div>
      <div class="pager"><button :disabled="!products.prev_page_url" @click="load(products.current_page - 1)">Previous</button><span>Page {{ products.current_page || 1 }} of {{ products.last_page || 1 }}</span><button :disabled="!products.next_page_url" @click="load(products.current_page + 1)">Next</button></div>
      <div v-if="shop.compare.length" class="compare-panel"><h2>Compare Products</h2><div class="compare-grid"><article v-for="item in shop.compare" :key="item.id"><strong>{{ item.name }}</strong><span>{{ shop.money(item.effective_price) }}</span><span>{{ item.average_rating }} stars</span><span>{{ item.product_type }}</span></article></div></div>
    </div>
  </section>
</template>
