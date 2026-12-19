import { createRouter, createWebHistory } from 'vue-router';
const Home = () => import('./pages/Home.vue');
const Catalog = () => import('./pages/Catalog.vue');
const Categories = () => import('./pages/Categories.vue');
const ProductDetails = () => import('./pages/ProductDetails.vue');
const Cart = () => import('./pages/Cart.vue');
const Checkout = () => import('./pages/Checkout.vue');
const Account = () => import('./pages/Account.vue');
const AdminDashboard = () => import('./pages/AdminDashboard.vue');

const routes = [
  { path: '/', component: Home },
  { path: '/shop', component: Catalog },
  { path: '/categories', component: Categories },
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
