<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '../api';
import ProductCard from '../components/ProductCard.vue';
import { useShopStore } from '../stores/shop';

const route = useRoute();
const shop = useShopStore();
const product = ref(null);
const related = ref([]);
const active = ref('');
const tab = ref('description');

onMounted(async () => {
  const { data } = await api.get(`/products/${route.params.slug}`);
  product.value = data.product;
  related.value = data.related;
  active.value = product.value.primary_image || product.value.images?.[0]?.image_path;
});
</script>

<template>
  <section v-if="product" class="container product-detail">
    <div class="gallery">
      <img class="zoom-img" :src="active" :alt="product.name">
      <div class="thumbs"><button v-for="img in product.images" :key="img.id" @click="active = img.image_path"><img :src="img.image_path" :alt="img.alt_text"></button></div>
    </div>
    <div class="detail-info">
      <p class="crumb">{{ product.category.name }} / {{ product.brand.name }} / {{ product.sku }}</p>
      <h1>{{ product.name }}</h1>
      <div class="stars">★★★★★ <span>{{ product.average_rating }} rating</span></div>
      <p class="price">{{ shop.money(product.effective_price) }} <s v-if="product.sale_price">{{ shop.money(product.price) }}</s></p>
      <p>{{ product.short_description }}</p>
      <p class="stock">{{ product.stock_status }} · {{ product.stock_quantity }} available</p>
      <div class="detail-actions"><button class="btn-primary" @click="shop.addToCart(product)"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button><RouterLink class="btn-dark" to="/checkout">Buy Now</RouterLink><button class="icon-btn"><i class="fa-regular fa-heart"></i></button><button class="icon-btn" @click="shop.toggleCompare(product)"><i class="fa-solid fa-code-compare"></i></button></div>
      <div class="tabs"><button v-for="name in ['description','specifications','reviews','shipping']" :class="{ active: tab === name }" @click="tab = name">{{ name }}</button></div>
      <div class="tab-body">
        <p v-if="tab === 'description'">{{ product.description }}</p>
        <dl v-else-if="tab === 'specifications'"><template v-for="spec in product.specifications"><dt>{{ spec.attribute }}</dt><dd>{{ spec.value }}</dd></template></dl>
        <div v-else-if="tab === 'reviews'"><p v-for="review in product.reviews" :key="review.id">{{ review.rating }} stars - {{ review.review }}</p></div>
        <p v-else>Free Nairobi delivery above KES 50,000. County delivery is estimated at checkout and shared with tracking details after dispatch.</p>
      </div>
    </div>
  </section>
  <section class="container section"><div class="section-head"><h2>Related Products</h2></div><div class="product-grid"><ProductCard v-for="item in related" :key="item.id" :product="item" /></div></section>
</template>
