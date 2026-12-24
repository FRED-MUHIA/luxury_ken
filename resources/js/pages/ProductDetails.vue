<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import api from '../api';
import ProductCard from '../components/ProductCard.vue';
import { onStorefrontUpdate, publishStorefrontUpdate } from '../storefrontSync';
import { useShopStore } from '../stores/shop';

const route = useRoute();
const shop = useShopStore();
const product = ref(null);
const related = ref([]);
const active = ref('');
const imageViewerOpen = ref(false);
const selectedSize = ref('');
const quantity = ref(1);
const tab = ref('description');
const hoveredRating = ref(0);
const reviewSubmitting = ref(false);
const reviewDeletingId = ref(null);
const reviewNotice = ref('');
const reviewError = ref('');
const reviewForm = reactive({ rating: 0, review: '' });
let stopStorefrontSync;

const customerReview = computed(() => product.value?.reviews?.find((review) => review.user_id === shop.user?.id));
const sizeOptions = computed(() => {
  if (product.value?.variants?.length) {
    return product.value.variants.map((variant) => ({
      value: variant.size,
      available: Number(variant.stock_quantity) > 0,
      label: Number(variant.stock_quantity) > 0 ? `${variant.size} · ${variant.stock_quantity} available` : `${variant.size} · sold out`,
    }));
  }
  const sizes = product.value?.specifications?.find((spec) => spec.attribute?.toLowerCase() === 'available sizes')?.value || '';
  return sizes.split(',').map((size) => size.trim()).filter(Boolean).map((size) => ({ value: size, label: size, available: true }));
});
const colorName = computed(() => product.value?.specifications?.find((spec) => spec.attribute?.toLowerCase() === 'color')?.value || '');

function stars(rating) {
  const filled = Math.round(Number(rating || 0));
  return `${'★'.repeat(filled)}${'☆'.repeat(5 - filled)}`;
}

function setExistingReview() {
  if (!customerReview.value) return;
  reviewForm.rating = customerReview.value.rating;
  reviewForm.review = customerReview.value.review;
}

async function loadProduct() {
  reviewForm.rating = 0;
  reviewForm.review = '';
  reviewNotice.value = '';
  reviewError.value = '';

  const { data } = await api.get(`/products/${route.params.slug}`);
  product.value = data.product;
  related.value = data.related;
  active.value = product.value.primary_image || product.value.images?.[0]?.image_path;
  selectedSize.value = '';
  quantity.value = 1;
  setExistingReview();
}

const maxQuantity = computed(() => Math.max(1, Number(product.value?.stock_quantity || 0)));
function setQuantity(value) {
  quantity.value = Math.min(maxQuantity.value, Math.max(1, Number(value) || 1));
}

function buyWithWhatsApp() {
  if (sizeOptions.value.length && !selectedSize.value) return;
  shop.openWhatsApp(shop.productWhatsAppUrl(product.value, quantity.value, { size: selectedSize.value, color: colorName.value }));
}

async function submitReview() {
  reviewNotice.value = '';
  reviewError.value = '';

  if (!reviewForm.rating) {
    reviewError.value = 'Choose a star rating before submitting.';
    return;
  }

  reviewSubmitting.value = true;
  try {
    const wasUpdate = Boolean(customerReview.value);
    await api.post('/reviews', { product_id: product.value.id, ...reviewForm });
    publishStorefrontUpdate();
    await loadProduct();
    tab.value = 'reviews';
    reviewNotice.value = wasUpdate ? 'Your review has been updated.' : 'Thanks for reviewing this product.';
  } catch (err) {
    reviewError.value = err.response?.data?.message || 'Unable to submit your review. Please try again.';
  } finally {
    reviewSubmitting.value = false;
  }
}

function canDeleteReview(review) {
  return Boolean(shop.user && (shop.isAdmin || review.user_id === shop.user.id));
}

async function deleteReview(review) {
  if (!confirm('Delete this review and star rating?')) return;
  reviewNotice.value = '';
  reviewError.value = '';
  reviewDeletingId.value = review.id;
  try {
    await api.delete(`/reviews/${review.id}`);
    await loadProduct();
    tab.value = 'reviews';
    reviewNotice.value = 'Review deleted.';
  } catch (err) {
    reviewError.value = err.response?.data?.message || 'Unable to delete the review.';
  } finally {
    reviewDeletingId.value = null;
  }
}

watch(() => route.params.slug, loadProduct, { immediate: true });
onMounted(() => { stopStorefrontSync = onStorefrontUpdate(loadProduct); });
onUnmounted(() => stopStorefrontSync?.());
</script>

<template>
  <div class="product-detail-page">
    <section v-if="product" class="container product-detail">
      <div class="gallery">
        <button class="gallery-image-button" type="button" :aria-label="`Open larger image of ${product.name}`" @click="imageViewerOpen = true"><img class="zoom-img" :src="active" :alt="product.name"></button>
        <div class="thumbs"><button v-for="img in product.images" :key="img.id" type="button" :class="{ active: active === img.image_path }" :aria-label="`View ${img.alt_text || product.name}`" @click="active = img.image_path"><img :src="img.image_path" :alt="img.alt_text"></button></div>
      </div>
      <div class="detail-info">
      <p class="crumb">{{ product.category.name }} / {{ product.brand.name }} / {{ product.sku }}</p>
      <h1>{{ product.name }}</h1>
      <div class="stars" :aria-label="`${product.average_rating} out of 5 stars`">{{ stars(product.average_rating) }} <span>{{ product.average_rating }} from {{ product.reviews.length }} review{{ product.reviews.length === 1 ? '' : 's' }}</span></div>
      <p class="price">{{ shop.moneyBoth(product.effective_price) }} <s v-if="product.sale_price">{{ shop.moneyBoth(product.price) }}</s></p>
      <p>{{ product.short_description }}</p>
      <div v-if="sizeOptions.length" class="product-choices">
        <div class="choice-heading"><strong>Choose your size</strong></div>
        <div class="size-options">
          <button v-for="size in sizeOptions" :key="size.value" type="button" :disabled="!size.available" :class="{ selected: selectedSize === size.value, unavailable: !size.available }" @click="selectedSize = size.value">{{ size.label }}</button>
        </div>
        <p v-if="colorName" class="selected-color">Color <strong>{{ colorName }}</strong></p>
      </div>
      <div class="product-quantity">
        <strong>Quantity</strong>
        <div class="quantity-control">
          <button type="button" aria-label="Decrease quantity" :disabled="quantity <= 1" @click="setQuantity(quantity - 1)">−</button>
          <input :value="quantity" type="number" min="1" :max="maxQuantity" aria-label="Product quantity" @change="setQuantity($event.target.value)">
          <button type="button" aria-label="Increase quantity" :disabled="quantity >= maxQuantity" @click="setQuantity(quantity + 1)">+</button>
        </div>
      </div>
      <p class="stock">{{ product.stock_status }}</p>
      <div class="detail-actions"><button class="btn-whatsapp" type="button" :disabled="sizeOptions.length > 0 && !selectedSize" @click="buyWithWhatsApp"><i class="fa-brands fa-whatsapp"></i> Buy with WhatsApp</button><button class="icon-btn" title="Add to wishlist"><i class="fa-regular fa-heart"></i></button><button class="icon-btn" title="Compare style" @click="shop.toggleCompare(product)"><i class="fa-solid fa-code-compare"></i></button></div>
      <div class="tabs"><button v-for="name in ['description','specifications','reviews','shipping']" :key="name" :class="{ active: tab === name }" @click="tab = name">{{ name }}</button></div>
      <div class="tab-body">
        <p v-if="tab === 'description'" class="tab-copy">{{ product.description || 'Product description coming soon.' }}</p>
        <dl v-else-if="tab === 'specifications'"><template v-for="spec in product.specifications" :key="spec.id"><dt>{{ spec.attribute }}</dt><dd>{{ spec.value }}</dd></template></dl>
        <div v-else-if="tab === 'reviews'" class="product-reviews">
          <div v-if="shop.user" class="review-editor">
            <h3>{{ customerReview ? 'Update your review' : 'Rate this product' }}</h3>
            <div class="star-picker" role="radiogroup" aria-label="Product rating" @mouseleave="hoveredRating = 0">
              <button
                v-for="star in 5"
                :key="star"
                type="button"
                role="radio"
                :aria-checked="reviewForm.rating === star"
                :aria-label="`${star} star${star === 1 ? '' : 's'}`"
                :class="{ selected: star <= (hoveredRating || reviewForm.rating) }"
                @mouseenter="hoveredRating = star"
                @focus="hoveredRating = star"
                @blur="hoveredRating = 0"
                @click="reviewForm.rating = star"
              >★</button>
            </div>
            <textarea v-model="reviewForm.review" rows="4" maxlength="2000" required placeholder="Share your experience with this product"></textarea>
            <button class="btn-primary" type="button" :disabled="reviewSubmitting || !reviewForm.review.trim()" @click="submitReview">
              {{ reviewSubmitting ? 'Submitting...' : customerReview ? 'Update Review' : 'Submit Review' }}
            </button>
            <p v-if="reviewNotice" class="review-notice">{{ reviewNotice }}</p>
            <p v-if="reviewError" class="review-error">{{ reviewError }}</p>
          </div>
          <div v-else class="review-login">
            <p>Log in to rate and review this product.</p>
            <RouterLink class="btn-primary" to="/account">Log in</RouterLink>
          </div>

          <div class="review-list">
            <h3>Customer Reviews</h3>
            <p v-if="!product.reviews.length" class="empty-state">No reviews yet. Be the first to review this product.</p>
            <article v-for="review in product.reviews" :key="review.id">
              <div><strong>{{ review.user?.name || 'Customer' }}</strong><span class="review-actions"><span class="review-stars" :aria-label="`${review.rating} out of 5 stars`">{{ stars(review.rating) }}</span><button v-if="canDeleteReview(review)" class="review-delete" type="button" :disabled="reviewDeletingId === review.id" @click="deleteReview(review)"><i class="fa-regular fa-trash-can"></i> {{ reviewDeletingId === review.id ? 'Deleting...' : 'Delete' }}</button></span></div>
              <p>{{ review.review }}</p>
            </article>
          </div>
        </div>
        <p v-else class="tab-copy">{{ product.shipping_information || 'Delivery rates and timing are shown at checkout. Contact us for help with sizing or a return.' }}</p>
      </div>
      </div>
    </section>
    <section class="container section related-shop-section"><div class="section-head"><h2>Related Products</h2></div><div class="product-grid shop-product-grid"><ProductCard v-for="item in related.slice(0, 4)" :key="item.id" :product="item" compact /></div></section>
    <div v-if="imageViewerOpen && active" class="product-image-viewer" role="dialog" aria-modal="true" :aria-label="`${product?.name} image preview`" @click.self="imageViewerOpen = false" @keydown.esc.window="imageViewerOpen = false">
      <button class="product-image-viewer-close" type="button" aria-label="Close image preview" @click="imageViewerOpen = false">×</button>
      <img :src="active" :alt="product?.name">
    </div>
  </div>
</template>
