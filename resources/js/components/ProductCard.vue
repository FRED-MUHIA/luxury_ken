<script setup>
import { useRouter } from 'vue-router';
import { useShopStore } from '../stores/shop';

const props = defineProps({ product: { type: Object, required: true } });
const router = useRouter();
const shop = useShopStore();
function openProduct() { router.push(`/product/${props.product.slug}`); }
</script>

<template>
  <article class="product-card group">
    <RouterLink :to="`/product/${product.slug}`" class="product-media">
      <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name" loading="lazy">
      <span v-if="product.discount_percent" class="badge">-{{ product.discount_percent }}%</span>
    </RouterLink>
    <div class="product-body">
      <p class="text-xs font-semibold uppercase text-slate-500">{{ product.brand?.name }} · {{ product.sku }}</p>
      <RouterLink :to="`/product/${product.slug}`" class="line-clamp-2 min-h-11 font-medium text-slate-950 hover:text-sky-700">{{ product.name }}</RouterLink>
      <div class="flex items-center gap-2 text-sm">
        <span class="text-amber-500">{{ '★'.repeat(Math.round(product.average_rating || 0)) }}{{ '☆'.repeat(5 - Math.round(product.average_rating || 0)) }}</span>
        <span class="text-slate-500">{{ product.average_rating }}</span>
      </div>
      <div class="flex items-end justify-between gap-3">
        <div>
          <p class="text-lg font-semibold text-slate-950">{{ shop.money(product.effective_price) }}</p>
          <p v-if="product.sale_price" class="text-sm text-slate-400 line-through">{{ shop.money(product.price) }}</p>
        </div>
        <span class="stock" :class="{ 'stock-out': product.stock_quantity === 0 }">{{ product.stock_status }}</span>
      </div>
      <div class="mt-3 grid grid-cols-[1fr_42px_42px] gap-2">
        <a class="btn-whatsapp justify-center" :href="shop.productWhatsAppUrl(product)" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Buy Now</a>
        <button class="icon-btn" title="Quick view" @click="openProduct"><i class="fa-regular fa-eye"></i></button>
        <button class="icon-btn" title="Compare" @click="shop.toggleCompare(product)"><i class="fa-solid fa-code-compare"></i></button>
      </div>
    </div>
  </article>
</template>
