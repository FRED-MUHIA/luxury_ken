<script setup>
import { onMounted } from 'vue';
import { useShopStore } from '../stores/shop';
const shop = useShopStore();
onMounted(() => shop.loadCart());
</script>

<template>
  <section class="container cart-page">
    <div><h1>Shopping Cart</h1><article v-for="item in shop.cart.items" :key="item.id" class="cart-item"><img :src="item.product.primary_image" :alt="item.product.name"><div><strong>{{ item.product.name }}</strong><span>{{ item.product.sku }}</span></div><input type="number" min="1" :value="item.quantity" @change="shop.updateCart(item, Number($event.target.value))"><b>{{ shop.moneyBoth(item.quantity * item.product.effective_price) }}</b><button class="icon-btn" @click="shop.removeCart(item)"><i class="fa-solid fa-xmark"></i></button></article></div>
    <aside class="summary"><h2>Order Summary</h2><p><span>Subtotal</span><b>{{ shop.money(shop.cart.summary.subtotal) }}</b></p><p><span>Shipping estimate</span><b>{{ shop.money(shop.cart.summary.shipping_estimate) }}</b></p><p class="total"><span>Total</span><b>{{ shop.money(shop.cart.summary.total) }}</b></p><RouterLink class="btn-primary w-full justify-center" to="/checkout">Checkout</RouterLink></aside>
  </section>
</template>
