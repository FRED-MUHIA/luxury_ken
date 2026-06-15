<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../api';
import { useShopStore } from '../stores/shop';

const shop = useShopStore();
const login = reactive({ email: '', password: '' });
const dashboard = ref(null);
const loading = ref(false);
const loginLoading = ref(false);
const error = ref('');

async function loadDashboard() {
  if (!shop.user) return;
  loading.value = true;
  error.value = '';

  try {
    dashboard.value = (await api.get('/account/dashboard')).data;
  } catch {
    error.value = 'Unable to load dashboard data. Please login again.';
  } finally {
    loading.value = false;
  }
}

async function loginAndLoad() {
  loginLoading.value = true;
  error.value = '';

  try {
    await shop.login(login);
    await loadDashboard();
  } catch (err) {
    error.value = err.response?.data?.message
      || err.response?.data?.errors?.email?.[0]
      || 'Unable to login. Please check your credentials and try again.';
  } finally {
    loginLoading.value = false;
  }
}

onMounted(loadDashboard);
</script>

<template>
  <section class="container account">
    <form v-if="!shop.user" class="auth-panel" @submit.prevent="loginAndLoad">
      <h1>Customer Account</h1>
      <p v-if="error" class="admin-error">{{ error }}</p>
      <input v-model="login.email" type="email" placeholder="Email" autocomplete="email" required>
      <input v-model="login.password" type="password" placeholder="Password" autocomplete="current-password" required>
      <button class="btn-primary" :disabled="loginLoading">{{ loginLoading ? 'Logging in...' : 'Login' }}</button>
    </form>

    <div v-else class="account-grid">
      <aside class="auth-panel">
        <h1>{{ shop.user.name }}</h1>
        <p>{{ shop.user.email }}</p>
        <RouterLink v-if="shop.isAdmin" class="btn-dark" to="/admin">Open Admin Dashboard</RouterLink>
        <button class="btn-light" @click="loadDashboard">Refresh Account</button>
        <button class="btn-primary" @click="shop.logout">Logout</button>
      </aside>

      <div class="dashboard-panel">
        <div class="panel-head">
          <h2>{{ shop.isAdmin ? 'Admin Access' : 'Dashboard' }}</h2>
          <RouterLink v-if="shop.isAdmin" class="btn-primary" to="/admin">Manage Store</RouterLink>
        </div>

        <p v-if="loading" class="empty-state">Loading dashboard...</p>
        <p v-else-if="error" class="admin-error">{{ error }}</p>

        <div v-else-if="dashboard" class="metric-grid">
          <span>Orders <b>{{ dashboard.order_count }}</b></span>
          <span>Wishlist <b>{{ dashboard.wishlist_count }}</b></span>
        </div>

        <div v-if="shop.isAdmin" class="account-actions">
          <RouterLink to="/admin" class="admin-shortcut">
            <i class="fa-solid fa-gauge-high"></i>
            <span>
              <strong>Admin Dashboard</strong>
              <small>Add products, manage inventory, run POS sales, create invoices and email receipts.</small>
            </span>
          </RouterLink>
        </div>

        <section v-if="dashboard" class="account-orders">
          <h3>Recent Orders</h3>
          <article v-for="order in dashboard.orders" :key="order.id">
            <strong>{{ order.order_number }}</strong>
            <small>{{ order.status }} · {{ shop.money(order.total) }}</small>
          </article>
          <p v-if="!dashboard.orders.length" class="empty-state">No customer orders yet.</p>
        </section>
      </div>
    </div>
  </section>
</template>
