import { defineStore } from 'pinia';
import api from '../api';

export const useShopStore = defineStore('shop', {
  state: () => ({
    categories: [],
    brands: [],
    siteContent: null,
    cart: { items: [], summary: { subtotal: 0, shipping_estimate: 0, total: 0 } },
    user: JSON.parse(localStorage.getItem('corelix_user') || 'null'),
    compare: JSON.parse(localStorage.getItem('corelix_compare') || '[]'),
  }),
  getters: {
    cartCount: (state) => state.cart.items.reduce((total, item) => total + item.quantity, 0),
    isAdmin: (state) => state.user?.role === 'admin',
  },
  actions: {
    money(value) {
      return new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES', maximumFractionDigits: 0 }).format(Number(value || 0));
    },
    async loadMeta() {
      const [categories, brands] = await Promise.all([api.get('/categories'), api.get('/brands')]);
      this.categories = categories.data;
      this.brands = brands.data;
    },
    async loadSiteContent() {
      this.siteContent = (await api.get('/site-content')).data;
    },
    async loadCart() {
      const { data } = await api.get('/cart');
      this.cart = data;
    },
    async addToCart(product, quantity = 1) {
      await api.post('/cart', { product_id: product.id, quantity });
      await this.loadCart();
    },
    async updateCart(item, quantity) {
      await api.patch(`/cart/${item.id}`, { quantity });
      await this.loadCart();
    },
    async removeCart(item) {
      await api.delete(`/cart/${item.id}`);
      await this.loadCart();
    },
    async login(credentials) {
      const { data } = await api.post('/auth/login', credentials);
      localStorage.setItem('corelix_token', data.token);
      localStorage.setItem('corelix_user', JSON.stringify(data.user));
      this.user = data.user;
      await this.loadCart();
    },
    async logout() {
      await api.post('/auth/logout').catch(() => {});
      localStorage.removeItem('corelix_token');
      localStorage.removeItem('corelix_user');
      this.user = null;
    },
    toggleCompare(product) {
      const exists = this.compare.find((item) => item.id === product.id);
      this.compare = exists ? this.compare.filter((item) => item.id !== product.id) : [...this.compare.slice(-2), product];
      localStorage.setItem('corelix_compare', JSON.stringify(this.compare));
    },
  },
});
