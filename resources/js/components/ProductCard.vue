<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../api';
import { useShopStore } from '../stores/shop';

const props = defineProps({ product: { type: Object, required: true }, compact: { type: Boolean, default: false }, badgeLabel: { type: String, default: '' } });
const router = useRouter();
const shop = useShopStore();
const wishlistItemId = ref(null);
const wishlistPending = ref(false);
const wishlistError = ref('');
const primaryImage = computed(() => props.product.primary_image || props.product.images?.[0]?.image_path || '');
const secondaryImage = computed(() => props.product.images?.find((image) => image.image_path && image.image_path !== primaryImage.value)?.image_path || '');
const productBadge = computed(() => {
  if (props.badgeLabel) return props.badgeLabel;
  if (props.product.featured) return 'Trending';
  const createdAt = Date.parse(props.product.created_at || '');
  return Number.isFinite(createdAt) && Date.now() - createdAt >= 0 && Date.now() - createdAt <= 30 * 24 * 60 * 60 * 1000 ? 'New' : '';
});
const colorName = computed(() => props.product.specifications?.find((spec) => spec.attribute?.toLowerCase() === 'color')?.value || '');
const colorSwatch = computed(() => {
  const color = colorName.value.toLowerCase();
  if (color.includes('black')) return '#171717';
  if (color.includes('green') || color.includes('teal')) return '#254b45';
  if (color.includes('oat') || color.includes('canvas') || color.includes('cream')) return '#d7c8ac';
  if (color.includes('stone') || color.includes('gray') || color.includes('grey')) return '#aaa9a4';
  return '#c9a44c';
});
function openProduct() { router.push(`/product/${props.product.slug}`); }

async function toggleWishlist() {
  if (!shop.user) {
    router.push('/account');
    return;
  }
  if (wishlistPending.value) return;

  wishlistPending.value = true;
  wishlistError.value = '';
  try {
    if (wishlistItemId.value) {
      await api.delete(`/wishlist/${wishlistItemId.value}`);
      wishlistItemId.value = null;
    } else {
      const { data } = await api.post('/wishlist', { product_id: props.product.id });
      wishlistItemId.value = data.id;
    }
  } catch (error) {
    wishlistError.value = error.response?.data?.message || 'Unable to update your wishlist.';
  } finally {
    wishlistPending.value = false;
  }
}
</script>

<template>
  <article class="product-card group" :class="{ 'shop-product-card': compact, 'has-secondary-image': Boolean(secondaryImage) }">
    <div class="product-media-wrap">
      <RouterLink :to="`/product/${product.slug}`" class="product-media">
        <img class="product-media-primary" :src="primaryImage" :alt="product.name" loading="lazy">
        <img v-if="secondaryImage" class="product-media-secondary" :src="secondaryImage" :alt="`${product.name}, alternate view`" loading="lazy" aria-hidden="true">
        <span v-if="product.discount_percent" class="badge product-discount-badge" :class="{ 'has-product-status': productBadge }">-{{ product.discount_percent }}%</span>
      </RouterLink>
      <span v-if="productBadge" class="product-status-badge">{{ productBadge }}</span>
      <button class="product-card-heart" type="button" :class="{ active: wishlistItemId }" :disabled="wishlistPending" :aria-label="wishlistItemId ? 'Remove from wishlist' : 'Add to wishlist'" :title="wishlistItemId ? 'Remove from wishlist' : 'Add to wishlist'" @click="toggleWishlist">
        <i :class="wishlistItemId ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
      </button>
      <button class="product-card-order" type="button" @click="openProduct">Order Now <span aria-hidden="true">↗</span></button>
      <span v-if="wishlistError" class="product-card-error" role="status">{{ wishlistError }}</span>
    </div>
    <div v-if="compact" class="shop-product-body">
      <RouterLink :to="`/product/${product.slug}`" class="shop-product-name">{{ product.name }}</RouterLink>
      <div v-if="colorName" class="shop-product-color"><i :style="{ backgroundColor: colorSwatch }"></i>{{ colorName }}</div>
      <div class="shop-product-price">
        <span>{{ shop.moneyBoth(product.effective_price) }}</span>
        <s v-if="product.sale_price">{{ shop.moneyBoth(product.price) }}</s>
      </div>
    </div>
    <div v-else class="product-body">
      <p class="text-xs font-semibold uppercase text-slate-500">{{ product.brand?.name }} · {{ product.sku }}</p>
      <RouterLink :to="`/product/${product.slug}`" class="line-clamp-2 min-h-11 font-medium text-slate-950 hover:text-sky-700">{{ product.name }}</RouterLink>
      <div class="flex items-center gap-2 text-sm">
        <span class="text-amber-500">{{ '★'.repeat(Math.round(product.average_rating || 0)) }}{{ '☆'.repeat(5 - Math.round(product.average_rating || 0)) }}</span>
        <span class="text-slate-500">{{ product.average_rating }}</span>
      </div>
      <div class="flex items-end justify-between gap-3">
        <div>
          <p class="text-lg font-semibold text-slate-950">{{ shop.moneyBoth(product.effective_price) }}</p>
          <p v-if="product.sale_price" class="text-sm text-slate-400 line-through">{{ shop.moneyBoth(product.price) }}</p>
        </div>
        <span class="stock" :class="{ 'stock-out': product.stock_quantity === 0 }">{{ product.stock_status }}</span>
      </div>
      <div class="mt-3 grid grid-cols-[1fr_42px_42px] gap-2">
        <RouterLink class="btn-whatsapp justify-center" :to="`/product/${product.slug}`"><i class="fa-solid fa-ruler-horizontal"></i> Choose size</RouterLink>
        <button class="icon-btn" title="Quick view" @click="openProduct"><i class="fa-regular fa-eye"></i></button>
        <button class="icon-btn" title="Compare" @click="shop.toggleCompare(product)"><i class="fa-solid fa-code-compare"></i></button>
      </div>
    </div>
  </article>
</template>
