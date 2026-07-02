<script setup>
import { reactive, ref } from 'vue';
import api from '../api';
import { useShopStore } from '../stores/shop';

const shop = useShopStore();
const order = ref(null);
const form = reactive({ full_name: '', email: '', phone: '', address: '', city: '', county: '', postal_code: '', payment_method: 'mpesa', coupon_code: '' });

async function submit() {
  order.value = (await api.post('/orders', form)).data;
  shop.openWhatsApp(shop.orderWhatsAppUrl(order.value));
  await shop.loadCart();
}
</script>

<template>
  <section class="container checkout">
    <form class="checkout-form" @submit.prevent="submit"><h1>Checkout</h1><div class="form-grid"><input v-model="form.full_name" placeholder="Full name" required><input v-model="form.email" type="email" placeholder="Email" required><input v-model="form.phone" placeholder="Phone number" required><input v-model="form.address" placeholder="Address" required><input v-model="form.city" placeholder="City" required><input v-model="form.county" placeholder="County"><input v-model="form.postal_code" placeholder="Postal code"><input v-model="form.coupon_code" placeholder="Coupon code"></div><h2>Payment</h2><div class="pay-grid"><label v-for="method in ['mpesa','airtel_money','card','bank_transfer','cash_on_delivery']"><input v-model="form.payment_method" type="radio" :value="method"> {{ method.replaceAll('_',' ') }}</label></div><button class="btn-primary">Place Order</button></form>
    <aside v-if="order" class="summary"><h2>Order {{ order.order_number }}</h2><p>{{ order.payment_payload?.instructions }}</p><b>{{ shop.money(order.total) }}</b><a class="btn-whatsapp w-full justify-center" :href="shop.orderWhatsAppUrl(order)" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Send to WhatsApp</a></aside>
  </section>
</template>
