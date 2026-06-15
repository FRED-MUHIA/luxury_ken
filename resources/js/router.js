import { createRouter, createWebHistory } from 'vue-router';
import Home from './pages/Home.vue';
import Catalog from './pages/Catalog.vue';
import ProductDetails from './pages/ProductDetails.vue';
import Cart from './pages/Cart.vue';
import Checkout from './pages/Checkout.vue';
import Account from './pages/Account.vue';
import AdminDashboard from './pages/AdminDashboard.vue';

const routes = [
  { path: '/', component: Home },
  { path: '/shop', component: Catalog },
  { path: '/category/:slug', component: Catalog },
  { path: '/product/:slug', component: ProductDetails },
  { path: '/cart', component: Cart },
  { path: '/checkout', component: Checkout },
  { path: '/account', component: Account },
  { path: '/wishlist', component: Account },
  { path: '/compare', component: Catalog },
  { path: '/admin', component: AdminDashboard },
  { path: '/:pathMatch(.*)*', redirect: '/' },
];

export default createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
});
