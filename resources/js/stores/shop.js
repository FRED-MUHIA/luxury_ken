import { defineStore } from 'pinia';
import api from '../api';

const SELLER_WHATSAPP_NUMBER = '254715725901';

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
    sellerWhatsAppNumber: (state) => {
      const configured = state.siteContent?.footer?.whatsapp_url;
      if (!configured) return SELLER_WHATSAPP_NUMBER;

      let phone = configured;
      try {
        const url = new URL(configured);
        phone = url.searchParams.get('phone') || url.pathname.split('/').filter(Boolean).at(-1) || '';
      } catch {
        // The setting may contain a phone number instead of a full URL.
      }

      const normalized = String(phone).replace(/\D/g, '');
      return normalized || SELLER_WHATSAPP_NUMBER;
    },
  },
  actions: {
    money(value) {
      return new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES', maximumFractionDigits: 0 }).format(Number(value || 0));
    },
    moneyUsd(value) {
      const exchangeRate = Number(this.siteContent?.home?.usd_kes_rate) || 130.19;
      return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value || 0) / exchangeRate);
    },
    moneyBoth(value) {
      return `${this.money(value)} / ${this.moneyUsd(value)}`;
    },
    whatsappUrl(message) {
      return `https://wa.me/${this.sellerWhatsAppNumber}?text=${encodeURIComponent(message)}`;
    },
    productWhatsAppUrl(product, quantity = 1, options = {}) {
      const lines = [
        'Hello LUXURY, I would like to buy this style:',
        `Product: ${product.name}`,
        options.size ? `Size: ${options.size}` : null,
        options.color ? `Color: ${options.color}` : null,
        `SKU: ${product.sku}`,
        `Quantity: ${quantity}`,
        `Price: ${this.moneyBoth(product.effective_price)}`,
        `Page: ${window.location.href}`,
      ];

      return this.whatsappUrl(lines.filter(Boolean).join('\n'));
    },
    orderWhatsAppUrl(order) {
      const items = (order.items || []).map((item) => {
        const product = item.product_name || item.product?.name || 'Product';
        const sku = item.sku ? ` (${item.sku})` : '';
        return `- ${product}${sku} x ${item.quantity}: ${this.money(item.total)}`;
      });
      const address = [order.address, order.city, order.county, order.postal_code].filter(Boolean).join(', ');
      const lines = [
        'Hello LUXURY, a new order has been placed:',
        `Order: ${order.order_number}`,
        `Customer: ${order.full_name}`,
        `Phone: ${order.phone}`,
        `Email: ${order.email}`,
        `Address: ${address}`,
        '',
        'Products:',
        ...items,
        '',
        `Subtotal: ${this.money(order.subtotal)}`,
        `Shipping: ${this.money(order.shipping_total)}`,
        `Discount: ${this.money(order.discount_total)}`,
        `Total: ${this.money(order.total)}`,
        `Payment: ${String(order.payment_method || '').replaceAll('_', ' ')}`,
      ];

      return this.whatsappUrl(lines.filter((line) => line !== null && line !== undefined).join('\n'));
    },
    openWhatsApp(url) {
      const opened = window.open(url, '_blank', 'noopener');
      if (!opened) window.location.href = url;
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
