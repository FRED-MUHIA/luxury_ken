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
const showFilters = ref(false);
const filters = ref({ category: route.params.slug || '', brand: '', min_price: '', max_price: '', availability: '', rating: '', type: '', color: route.query.color || '', sort: 'newest' });
const categoryTitle = computed(() => route.params.slug
  ? route.params.slug.replaceAll('-', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
  : 'Shop All Styles');
let stopStorefrontSync;

async function load(page = 1) {
  const params = { ...filters.value, page, q: route.query.q };
  products.value = (await api.get('/products', { params })).data;
}

onMounted(async () => {
  await shop.loadMeta();
  await load();
  stopStorefrontSync = onStorefrontUpdate(() => load(products.value.current_page || 1));
});
onUnmounted(() => stopStorefrontSync?.());
watch(() => [route.params.slug, route.query.q, route.query.color], () => {
  filters.value.category = route.params.slug || '';
  filters.value.color = route.query.color || '';
  load();
});
</script>

<template>
  <section class="shop-page">
    <h1 class="sr-only">{{ categoryTitle }}</h1>
    <div class="shop-toolbar">
      <button class="shop-toolbar-button" type="button" :aria-expanded="showFilters" @click="showFilters = !showFilters">
        Filters <i :class="showFilters ? 'fa-solid fa-chevron-up' : 'fa-solid fa-chevron-down'"></i>
      </button>
      <label class="shop-sort-control">Sort
        <select v-model="filters.sort" aria-label="Sort products" @change="load()">
          <option value="newest">New arrivals</option><option value="price_low">Price: low to high</option><option value="price_high">Price: high to low</option><option value="best_selling">Best selling</option><option value="popular">Top rated</option>
        </select>
        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
      </label>
      <span class="shop-result-count">Showing {{ products.total || 0 }} results</span>
    </div>
    <aside v-if="showFilters" class="filters shop-filter-panel">
      <h2>Filters</h2>
      <label>Category<select v-model="filters.category" @change="load()"><option value="">All Categories</option><option v-for="category in shop.categories" :key="category.id" :value="category.slug">{{ category.name }}</option></select></label>
      <label>Collection<select v-model="filters.brand" @change="load()"><option value="">All</option><option v-for="brand in shop.brands" :value="brand.slug">{{ brand.name }}</option></select></label>
      <label>Style<input v-model="filters.type" placeholder="jacket, sweater, leggings..." @change="load()"></label>
      <label>Color<input v-model="filters.color" placeholder="green, black, oatmeal..." @change="load()"></label>
      <label>Min Price<input v-model="filters.min_price" type="number" @change="load()"></label>
      <label>Max Price<input v-model="filters.max_price" type="number" @change="load()"></label>
      <label>Availability<select v-model="filters.availability" @change="load()"><option value="">Any</option><option value="in_stock">In stock</option><option value="out_of_stock">Out of stock</option></select></label>
      <label>Rating<select v-model="filters.rating" @change="load()"><option value="">Any</option><option value="4">4 stars+</option><option value="3">3 stars+</option></select></label>
    </aside>
    <div class="product-grid shop-product-grid"><ProductCard v-for="product in products.data" :key="product.id" :product="product" compact /></div>
    <div class="pager shop-pager"><button :disabled="!products.prev_page_url" @click="load(products.current_page - 1)">Previous</button><span>Page {{ products.current_page || 1 }} of {{ products.last_page || 1 }}</span><button :disabled="!products.next_page_url" @click="load(products.current_page + 1)">Next</button></div>
    <div v-if="shop.compare.length" class="container compare-panel"><h2>Compare Products</h2><div class="compare-grid"><article v-for="item in shop.compare" :key="item.id"><strong>{{ item.name }}</strong><span>{{ shop.moneyBoth(item.effective_price) }}</span><span>{{ item.average_rating }} stars</span><span>{{ item.product_type }}</span></article></div></div>
  </section>
</template>
