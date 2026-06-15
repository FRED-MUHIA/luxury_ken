<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '../api';
import { useShopStore } from '../stores/shop';

const shop = useShopStore();
const tab = ref('overview');
const dashboard = ref(null);
const products = ref({ data: [] });
const catalogueCategories = ref({ data: [] });
const catalogueBrands = ref({ data: [] });
const banners = ref({ data: [] });
const posProducts = ref([]);
const clients = ref({ data: [] });
const orders = ref({ data: [] });
const categories = ref([]);
const brands = ref([]);
const editingId = ref(null);
const editingCategoryId = ref(null);
const editingBrandId = ref(null);
const editingBannerId = ref(null);
const selectedClientId = ref('');
const documentClientId = ref('');
const posSearch = ref('');
const posCart = ref([]);
const documentItems = ref([]);
const invoice = ref(null);
const notice = ref('');
const error = ref('');

const productForm = reactive({
  category_id: '',
  brand_id: '',
  sku: '',
  name: '',
  slug: '',
  short_description: '',
  description: '',
  price: '',
  sale_price: '',
  stock_quantity: 0,
  product_type: '',
  featured: false,
  status: 'active',
  images: [{ image_path: '', alt_text: '', is_primary: true }],
  specifications: [{ attribute: '', value: '' }],
});

const categoryForm = reactive({
  parent_id: '',
  name: '',
  slug: '',
  image: '',
  description: '',
  featured: true,
  status: true,
});

const brandForm = reactive({
  name: '',
  slug: '',
  logo: '',
  featured: true,
  status: true,
});

const bannerForm = reactive({
  title: '',
  subtitle: '',
  image: '',
  button_text: '',
  button_url: '',
  placement: 'home_hero',
  sort_order: 0,
  active: true,
});

const clientForm = reactive({
  name: '',
  email: '',
  phone: '',
  company: '',
  address: '',
  city: '',
  county: '',
  notes: '',
});

const posForm = reactive({
  coupon_code: '',
  discount_total: 0,
  payment_method: 'cash',
  send_email: true,
});

const documentForm = reactive({
  document_type: 'invoice',
  client_name: '',
  client_email: '',
  client_phone: '',
  client_address: '',
  discount_total: 0,
  payment_method: 'cash',
  send_email: true,
});

const pageBuilder = reactive({
  header: {
    topbar_text: '',
    phone_label: '',
    phone: '',
    search_placeholder: '',
    tagline: '',
    nav_links: [],
  },
  home: {
    hero_subtitle: '',
    hero_address: '',
    hero_phone_label: '',
    hero_button_text: '',
    hero_features: [
      { label: 'Printers', icon: 'fa-solid fa-print' },
      { label: 'Laptops', icon: 'fa-solid fa-laptop' },
      { label: 'Networking', icon: 'fa-solid fa-wifi' },
      { label: 'Toners', icon: 'fa-solid fa-fill-drip' },
    ],
    featured_categories_title: '',
    featured_categories_link: '',
    best_sellers_title: '',
    best_sellers_link: '',
    offers_title: '',
    offers_label: '',
    new_arrivals_title: '',
    new_arrivals_link: '',
  },
  footer: {
    tagline: '',
    description: '',
    whatsapp_url: '',
    shop_title: '',
    shop_links: [],
    support_title: '',
    support_links: [],
    newsletter_title: '',
    newsletter_placeholder: '',
  },
});

const posSubtotal = computed(() => posCart.value.reduce((sum, item) => sum + item.quantity * item.price, 0));
const posTotal = computed(() => Math.max(0, posSubtotal.value - Number(posForm.discount_total || 0)));
const documentSubtotal = computed(() => documentItems.value.reduce((sum, item) => sum + item.quantity * item.price, 0));
const documentTotal = computed(() => Math.max(0, documentSubtotal.value - Number(documentForm.discount_total || 0)));
const todayLabel = computed(() => new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date()));

onMounted(async () => {
  if (!shop.user) {
    try {
      const { data } = await api.get('/auth/me');
      shop.user = data.user;
      localStorage.setItem('corelix_user', JSON.stringify(data.user));
    } catch {
      return;
    }
  }

  if (shop.isAdmin) {
    await loadAll();
  }
});

async function loadAll() {
  await Promise.all([loadDashboard(), loadProducts(), loadCatalogues(), loadBanners(), loadMeta(), loadPosProducts(), loadClients(), loadOrders(), loadPageBuilder()]);
}

async function loadDashboard() {
  dashboard.value = (await api.get('/admin/dashboard')).data;
}

async function loadProducts(page = 1) {
  products.value = (await api.get('/admin/products', { params: { page, per_page: 10 } })).data;
}

async function loadCatalogues() {
  const [categoryResponse, brandResponse] = await Promise.all([
    api.get('/admin/categories'),
    api.get('/admin/brands'),
  ]);
  catalogueCategories.value = categoryResponse.data;
  catalogueBrands.value = brandResponse.data;
}

async function loadBanners() {
  banners.value = (await api.get('/admin/banners')).data;
}

async function loadMeta() {
  const [cat, brand] = await Promise.all([api.get('/categories'), api.get('/brands')]);
  categories.value = cat.data;
  brands.value = brand.data;
}

async function loadPosProducts() {
  posProducts.value = (await api.get('/admin/pos/products', { params: { q: posSearch.value } })).data;
}

async function loadClients(page = 1) {
  clients.value = (await api.get('/admin/pos/clients', { params: { page } })).data;
}

async function loadOrders(page = 1) {
  orders.value = (await api.get('/admin/orders', { params: { page, per_page: 8 } })).data;
}

async function loadPageBuilder() {
  const { data } = await api.get('/admin/page-builder');
  Object.assign(pageBuilder.header, data.header);
  Object.assign(pageBuilder.home, data.home);
  Object.assign(pageBuilder.footer, data.footer);
  pageBuilder.header.nav_links = data.header.nav_links || [];
  pageBuilder.home.hero_features = data.home.hero_features || pageBuilder.home.hero_features;
  pageBuilder.footer.shop_links = data.footer.shop_links || [];
  pageBuilder.footer.support_links = data.footer.support_links || [];
}

function resetProduct() {
  editingId.value = null;
  Object.assign(productForm, {
    category_id: '',
    brand_id: '',
    sku: '',
    name: '',
    slug: '',
    short_description: '',
    description: '',
    price: '',
    sale_price: '',
    stock_quantity: 0,
    product_type: '',
    featured: false,
    status: 'active',
    images: [{ image_path: '', alt_text: '', is_primary: true }],
    specifications: [{ attribute: '', value: '' }],
  });
}

async function editProduct(product) {
  const { data } = await api.get(`/admin/products/${product.id}`);
  editingId.value = data.id;
  Object.assign(productForm, {
    category_id: data.category_id,
    brand_id: data.brand_id,
    sku: data.sku,
    name: data.name,
    slug: data.slug,
    short_description: data.short_description || '',
    description: data.description || '',
    price: data.price,
    sale_price: data.sale_price || '',
    stock_quantity: data.stock_quantity,
    product_type: data.product_type || '',
    featured: data.featured,
    status: data.status,
    images: data.images?.length ? data.images.map((img) => ({ image_path: img.image_path, alt_text: img.alt_text || '', is_primary: img.is_primary })) : [{ image_path: '', alt_text: '', is_primary: true }],
    specifications: data.specifications?.length ? data.specifications.map((spec) => ({ attribute: spec.attribute, value: spec.value })) : [{ attribute: '', value: '' }],
  });
  tab.value = 'products';
}

async function saveProduct() {
  clearMessages();
  const payload = {
    ...productForm,
    images: productForm.images.filter((img) => img.image_path),
    specifications: productForm.specifications.filter((spec) => spec.attribute && spec.value),
  };

  if (editingId.value) {
    await api.put(`/admin/products/${editingId.value}`, payload);
    notice.value = 'Product updated and storefront data refreshed.';
  } else {
    await api.post('/admin/products', payload);
    notice.value = 'Product added and available to the storefront.';
  }

  resetProduct();
  await Promise.all([loadProducts(), loadPosProducts(), loadDashboard()]);
}

async function deleteProduct(product) {
  if (!confirm(`Delete ${product.name}?`)) return;
  await api.delete(`/admin/products/${product.id}`);
  notice.value = 'Product deleted.';
  await Promise.all([loadProducts(), loadDashboard()]);
}

function addProductImage() {
  productForm.images.push({ image_path: '', alt_text: '', is_primary: false });
}

async function uploadImage(event, folder, setUrl) {
  const file = event.target.files?.[0];
  if (!file) return;

  clearMessages();

  try {
    const formData = new FormData();
    formData.append('image', file);
    formData.append('folder', folder);

    const { data } = await api.post('/admin/uploads/images', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    setUrl(data.url);
    notice.value = 'Image uploaded.';
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to upload image. Use JPG, PNG, WebP or GIF under 5MB.';
  } finally {
    event.target.value = '';
  }
}

function addProductSpec() {
  productForm.specifications.push({ attribute: '', value: '' });
}

function resetCategory() {
  editingCategoryId.value = null;
  Object.assign(categoryForm, {
    parent_id: '',
    name: '',
    slug: '',
    image: '',
    description: '',
    featured: true,
    status: true,
  });
}

function editCategory(category) {
  editingCategoryId.value = category.id;
  Object.assign(categoryForm, {
    parent_id: category.parent_id || '',
    name: category.name,
    slug: category.slug || '',
    image: category.image || '',
    description: category.description || '',
    featured: Boolean(category.featured),
    status: Boolean(category.status),
  });
  tab.value = 'catalogues';
}

async function saveCategory() {
  clearMessages();
  const payload = { ...categoryForm, parent_id: categoryForm.parent_id || null };

  if (editingCategoryId.value) {
    await api.put(`/admin/categories/${editingCategoryId.value}`, payload);
    notice.value = 'Catalogue category updated.';
  } else {
    await api.post('/admin/categories', payload);
    notice.value = 'Catalogue category added.';
  }

  resetCategory();
  await Promise.all([loadCatalogues(), loadMeta(), loadDashboard()]);
}

async function deleteCategory(category) {
  if (!confirm(`Delete ${category.name}? Products using it may block deletion.`)) return;
  clearMessages();
  await api.delete(`/admin/categories/${category.id}`);
  notice.value = 'Catalogue category deleted.';
  await Promise.all([loadCatalogues(), loadMeta(), loadDashboard()]);
}

function resetBrand() {
  editingBrandId.value = null;
  Object.assign(brandForm, {
    name: '',
    slug: '',
    logo: '',
    featured: true,
    status: true,
  });
}

function editBrand(brand) {
  editingBrandId.value = brand.id;
  Object.assign(brandForm, {
    name: brand.name,
    slug: brand.slug || '',
    logo: brand.logo || '',
    featured: Boolean(brand.featured),
    status: Boolean(brand.status),
  });
  tab.value = 'catalogues';
}

async function saveBrand() {
  clearMessages();

  if (editingBrandId.value) {
    await api.put(`/admin/brands/${editingBrandId.value}`, brandForm);
    notice.value = 'Brand catalogue updated.';
  } else {
    await api.post('/admin/brands', brandForm);
    notice.value = 'Brand catalogue added.';
  }

  resetBrand();
  await Promise.all([loadCatalogues(), loadMeta(), loadDashboard()]);
}

async function deleteBrand(brand) {
  if (!confirm(`Delete ${brand.name}? Products using it may block deletion.`)) return;
  clearMessages();
  await api.delete(`/admin/brands/${brand.id}`);
  notice.value = 'Brand deleted.';
  await Promise.all([loadCatalogues(), loadMeta(), loadDashboard()]);
}

function resetBanner() {
  editingBannerId.value = null;
  Object.assign(bannerForm, {
    title: '',
    subtitle: '',
    image: '',
    button_text: '',
    button_url: '',
    placement: 'home_hero',
    sort_order: banners.value.data?.length || 0,
    active: true,
  });
}

function editBanner(banner) {
  editingBannerId.value = banner.id;
  Object.assign(bannerForm, {
    title: banner.title,
    subtitle: banner.subtitle || '',
    image: banner.image || '',
    button_text: banner.button_text || '',
    button_url: banner.button_url || '',
    placement: banner.placement || 'home_hero',
    sort_order: banner.sort_order ?? 0,
    active: Boolean(banner.active),
  });
  tab.value = 'page-builder';
}

async function saveBanner() {
  clearMessages();
  const payload = { ...bannerForm, sort_order: Number(bannerForm.sort_order || 0) };

  if (editingBannerId.value) {
    await api.put(`/admin/banners/${editingBannerId.value}`, payload);
    notice.value = 'Slider image updated.';
  } else {
    await api.post('/admin/banners', payload);
    notice.value = 'Slider image added.';
  }

  resetBanner();
  await loadBanners();
}

async function deleteBanner(banner) {
  if (!confirm(`Delete slider image "${banner.title}"?`)) return;
  clearMessages();
  await api.delete(`/admin/banners/${banner.id}`);
  notice.value = 'Slider image deleted.';
  await loadBanners();
}

function addBuilderLink(list, defaults = {}) {
  list.push({ label: '', url: '/', icon: '', dropdown: false, ...defaults });
}

function removeBuilderLink(list, index) {
  list.splice(index, 1);
}

async function savePageBuilder() {
  clearMessages();
  const { data } = await api.put('/admin/page-builder', pageBuilder);
  Object.assign(pageBuilder.header, data.header);
  Object.assign(pageBuilder.home, data.home);
  Object.assign(pageBuilder.footer, data.footer);
  pageBuilder.header.nav_links = data.header.nav_links || [];
  pageBuilder.home.hero_features = data.home.hero_features || pageBuilder.home.hero_features;
  pageBuilder.footer.shop_links = data.footer.shop_links || [];
  pageBuilder.footer.support_links = data.footer.support_links || [];
  shop.siteContent = data;
  notice.value = 'Page builder content saved and published.';
}

async function saveClient() {
  clearMessages();
  const { data } = await api.post('/admin/pos/clients', clientForm);
  selectedClientId.value = data.id;
  Object.keys(clientForm).forEach((key) => (clientForm[key] = ''));
  notice.value = 'Client added.';
  await loadClients();
}

function addToPos(product) {
  const existing = posCart.value.find((item) => item.product_id === product.id);
  if (existing) {
    existing.quantity += 1;
    return;
  }
  posCart.value.push({
    product_id: product.id,
    name: product.name,
    sku: product.sku,
    quantity: 1,
    price: Number(product.effective_price),
    stock: product.stock_quantity,
  });
}

function removePosItem(index) {
  posCart.value.splice(index, 1);
}

function addToDocument(product) {
  const existing = documentItems.value.find((item) => item.product_id === product.id);
  if (existing) {
    existing.quantity += 1;
    return;
  }
  documentItems.value.push({
    product_id: product.id,
    name: product.name,
    sku: product.sku,
    quantity: 1,
    price: Number(product.effective_price),
    stock: product.stock_quantity,
  });
}

function removeDocumentItem(index) {
  documentItems.value.splice(index, 1);
}

async function checkoutPos() {
  clearMessages();
  if (!posCart.value.length) {
    error.value = 'Add at least one product to the POS cart.';
    return;
  }

  const payload = {
    client_id: selectedClientId.value || undefined,
    client: selectedClientId.value ? undefined : { name: 'Walk-in Client', email: '', phone: '' },
    items: posCart.value.map((item) => ({ product_id: item.product_id, quantity: item.quantity, price: item.price })),
    coupon_code: posForm.coupon_code || undefined,
    discount_total: Number(posForm.discount_total || 0),
    payment_method: posForm.payment_method,
    payment_status: 'paid',
    send_email: posForm.send_email,
  };

  const { data } = await api.post('/admin/pos/checkout', payload);
  invoice.value = data.invoice;
  posCart.value = [];
  notice.value = data.email_sent ? 'Sale completed and receipt emailed.' : 'Sale completed.';
  await Promise.all([loadDashboard(), loadProducts(), loadPosProducts(), loadOrders()]);
}

async function createDocument() {
  clearMessages();
  if (!documentItems.value.length) {
    error.value = 'Add at least one product to the invoice or receipt.';
    return;
  }

  const payload = {
    document_type: documentForm.document_type,
    client_id: documentClientId.value || undefined,
    client: documentClientId.value ? undefined : {
      name: documentForm.client_name || 'Walk-in Client',
      email: documentForm.client_email,
      phone: documentForm.client_phone,
      address: documentForm.client_address,
    },
    items: documentItems.value.map((item) => ({ product_id: item.product_id, quantity: item.quantity, price: item.price })),
    discount_total: Number(documentForm.discount_total || 0),
    payment_method: documentForm.payment_method,
    send_email: documentForm.send_email,
  };

  const { data } = await api.post('/admin/pos/documents', payload);
  invoice.value = data.invoice;
  documentItems.value = [];
  documentClientId.value = '';
  Object.assign(documentForm, {
    document_type: 'invoice',
    client_name: '',
    client_email: '',
    client_phone: '',
    client_address: '',
    discount_total: 0,
    payment_method: 'cash',
    send_email: true,
  });
  notice.value = `${data.invoice.title} created${data.email_sent ? ' and emailed' : ''}.`;
  await Promise.all([loadDashboard(), loadProducts(), loadPosProducts(), loadOrders()]);
}

async function previewInvoice(order) {
  invoice.value = (await api.get(`/admin/pos/invoices/${order.id}`)).data;
}

async function emailInvoice(order) {
  await api.post(`/admin/pos/invoices/${order.id}/email`);
  notice.value = 'Receipt email sent.';
}

function printInvoice() {
  window.print();
}

function formatDate(value) {
  return value ? new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value)) : todayLabel.value;
}

function clearMessages() {
  notice.value = '';
  error.value = '';
}
</script>

<template>
  <section class="container admin">
    <div class="section-head">
      <h1>Admin Dashboard</h1>
      <RouterLink to="/shop">Storefront</RouterLink>
    </div>

    <div v-if="!shop.isAdmin" class="auth-panel">
      <h2>Admin login required</h2>
      <p class="mb-4 text-sm text-slate-500">Use the admin account to manage products, POS and invoices.</p>
      <RouterLink class="btn-primary" to="/account">Login</RouterLink>
    </div>

    <template v-else>
      <div v-if="notice" class="admin-notice">{{ notice }}</div>
      <div v-if="error" class="admin-error">{{ error }}</div>

      <nav class="admin-tabs">
        <button :class="{ active: tab === 'overview' }" @click="tab = 'overview'"><i class="fa-solid fa-chart-line"></i> Overview</button>
        <button :class="{ active: tab === 'page-builder' }" @click="tab = 'page-builder'"><i class="fa-solid fa-pen-ruler"></i> Page Builder</button>
        <button :class="{ active: tab === 'products' }" @click="tab = 'products'"><i class="fa-solid fa-box"></i> Products</button>
        <button :class="{ active: tab === 'catalogues' }" @click="tab = 'catalogues'"><i class="fa-solid fa-layer-group"></i> Catalogues</button>
        <button :class="{ active: tab === 'pos' }" @click="tab = 'pos'"><i class="fa-solid fa-cash-register"></i> Point of Sale</button>
        <button :class="{ active: tab === 'clients' }" @click="tab = 'clients'"><i class="fa-solid fa-users"></i> Clients</button>
        <button :class="{ active: tab === 'invoices' }" @click="tab = 'invoices'"><i class="fa-solid fa-file-invoice"></i> Invoices</button>
      </nav>

      <section v-if="tab === 'overview' && dashboard">
        <div class="metric-grid">
          <span>Revenue <b>{{ shop.money(dashboard.metrics.revenue) }}</b></span>
          <span>Orders <b>{{ dashboard.metrics.orders }}</b></span>
          <span>Customers <b>{{ dashboard.metrics.customers }}</b></span>
          <span>Products <b>{{ dashboard.metrics.products }}</b></span>
        </div>
        <div class="admin-grid">
          <section><h2>Top Selling Items</h2><article v-for="item in dashboard.top_selling" :key="item.id"><strong>{{ item.name }}</strong><span>{{ item.sold_count }} sold</span></article></section>
          <section><h2>Recent Orders</h2><article v-for="order in dashboard.recent_orders" :key="order.id"><strong>{{ order.order_number }}</strong><span>{{ order.status }} · {{ shop.money(order.total) }}</span></article></section>
        </div>
      </section>

      <section v-if="tab === 'products'" class="admin-workspace">
        <form class="admin-panel product-editor" @submit.prevent="saveProduct">
          <div class="panel-head"><h2>{{ editingId ? 'Edit Product' : 'Add Product' }}</h2><button type="button" class="btn-light" @click="resetProduct">Reset</button></div>
          <div class="form-grid">
            <label>Name<input v-model="productForm.name" required></label>
            <label>SKU<input v-model="productForm.sku" required></label>
            <label>Category<select v-model="productForm.category_id" required><option value="">Select</option><option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></label>
            <label>Brand<select v-model="productForm.brand_id" required><option value="">Select</option><option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select></label>
            <label>Price<input v-model="productForm.price" type="number" min="0" required></label>
            <label>Sale Price<input v-model="productForm.sale_price" type="number" min="0"></label>
            <label>Stock<input v-model="productForm.stock_quantity" type="number" min="0" required></label>
            <label>Type<input v-model="productForm.product_type" placeholder="printer, laptop, toner..."></label>
            <label>Status<select v-model="productForm.status"><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select></label>
            <label class="check-line"><input v-model="productForm.featured" type="checkbox"> Featured</label>
          </div>
          <label>Short Description<textarea v-model="productForm.short_description"></textarea></label>
          <label>Description<textarea v-model="productForm.description" rows="4"></textarea></label>

          <div class="repeat-head"><h3>Product Images</h3><button type="button" class="btn-light" @click="addProductImage">Add Image</button></div>
          <div v-for="(image, index) in productForm.images" :key="index" class="repeat-row">
            <input v-model="image.image_path" placeholder="Image URL">
            <input v-model="image.alt_text" placeholder="Alt text">
            <label><input v-model="image.is_primary" type="checkbox"> Primary</label>
            <input type="file" accept="image/*" @change="uploadImage($event, 'products', (url) => (image.image_path = url))">
          </div>

          <div class="repeat-head"><h3>Features / Specifications</h3><button type="button" class="btn-light" @click="addProductSpec">Add Feature</button></div>
          <div v-for="(spec, index) in productForm.specifications" :key="index" class="repeat-row two">
            <input v-model="spec.attribute" placeholder="Feature e.g. Memory">
            <input v-model="spec.value" placeholder="Value e.g. 16GB DDR5">
          </div>

          <button class="btn-primary">{{ editingId ? 'Update Product' : 'Add Product' }}</button>
        </form>

        <div class="admin-panel">
          <h2>Products</h2>
          <article v-for="product in products.data" :key="product.id" class="admin-list-row">
            <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name">
            <div><strong>{{ product.name }}</strong><small>{{ product.sku }} · {{ product.brand?.name }} · {{ shop.money(product.effective_price) }}</small></div>
            <button class="btn-light" @click="editProduct(product)">Edit</button>
            <button class="btn-danger" @click="deleteProduct(product)">Delete</button>
          </article>
        </div>
      </section>

      <section v-if="tab === 'page-builder'" class="page-builder-layout">
        <form class="admin-panel page-builder-panel" @submit.prevent="saveBanner">
          <div class="panel-head">
            <h2>{{ editingBannerId ? 'Edit Slider Image' : 'Add Slider Image' }}</h2>
            <button type="button" class="btn-light" @click="resetBanner">Reset</button>
          </div>
          <div class="form-grid">
            <label>Title<input v-model="bannerForm.title" required placeholder="Business Laptop Deals"></label>
            <label>Subtitle<input v-model="bannerForm.subtitle" placeholder="Latitude, ThinkPad and Aspire notebooks"></label>
            <label>Image URL<input v-model="bannerForm.image" required placeholder="https://..."></label>
            <label>Upload Image<input type="file" accept="image/*" @change="uploadImage($event, 'banners', (url) => (bannerForm.image = url))"></label>
            <label>Button Text<input v-model="bannerForm.button_text" placeholder="Shop now"></label>
            <label>Button URL<input v-model="bannerForm.button_url" placeholder="/category/laptops"></label>
            <label>Sort Order<input v-model.number="bannerForm.sort_order" type="number" min="0"></label>
            <label>Placement<input v-model="bannerForm.placement" placeholder="home_hero"></label>
            <label class="check-line"><input v-model="bannerForm.active" type="checkbox"> Active</label>
          </div>
          <button class="btn-primary">{{ editingBannerId ? 'Update Slider' : 'Add Slider' }}</button>
        </form>

        <div class="admin-panel">
          <h2>Homepage Slider</h2>
          <article v-for="banner in banners.data" :key="banner.id" class="admin-list-row">
            <img :src="banner.image" :alt="banner.title">
            <div>
              <strong>{{ banner.title }}</strong>
              <small>{{ banner.placement || 'home_hero' }} · Order {{ banner.sort_order || 0 }} · {{ banner.active ? 'Active' : 'Hidden' }}</small>
            </div>
            <button class="btn-light" @click="editBanner(banner)">Edit</button>
            <button class="btn-danger" @click="deleteBanner(banner)">Delete</button>
          </article>
          <p v-if="!banners.data?.length" class="empty-state">No slider images yet.</p>
        </div>

        <form class="admin-panel page-builder-panel" @submit.prevent="savePageBuilder">
          <div class="panel-head">
            <h2>Header Content</h2>
            <button class="btn-primary">Save Page Builder</button>
          </div>
          <div class="form-grid">
            <label>Top Bar Text<input v-model="pageBuilder.header.topbar_text" required></label>
            <label>Phone Label<input v-model="pageBuilder.header.phone_label" required></label>
            <label>Phone Number<input v-model="pageBuilder.header.phone" required></label>
            <label>Search Placeholder<input v-model="pageBuilder.header.search_placeholder" required></label>
            <label>Logo Tagline<input v-model="pageBuilder.header.tagline" required></label>
          </div>

          <div class="repeat-head">
            <h3>Navigation Links</h3>
            <button type="button" class="btn-light" @click="addBuilderLink(pageBuilder.header.nav_links, { icon: 'fa-solid fa-circle' })">Add Nav Link</button>
          </div>
          <div v-for="(link, index) in pageBuilder.header.nav_links" :key="index" class="builder-link-row nav-link-row">
            <input v-model="link.label" placeholder="Label">
            <input v-model="link.url" placeholder="/category/printers">
            <input v-model="link.icon" placeholder="fa-solid fa-print">
            <label><input v-model="link.dropdown" type="checkbox"> Dropdown</label>
            <button type="button" class="btn-danger" @click="removeBuilderLink(pageBuilder.header.nav_links, index)">Remove</button>
          </div>
        </form>

        <form class="admin-panel page-builder-panel" @submit.prevent="savePageBuilder">
          <div class="panel-head">
            <h2>Homepage Content</h2>
            <button class="btn-primary">Save Page Builder</button>
          </div>
          <div class="form-grid">
            <label>Hero Subtitle<input v-model="pageBuilder.home.hero_subtitle" required></label>
            <label>Hero Phone Label<input v-model="pageBuilder.home.hero_phone_label" required></label>
            <label>Hero Button Text<input v-model="pageBuilder.home.hero_button_text" required></label>
            <label>Featured Categories Title<input v-model="pageBuilder.home.featured_categories_title" required></label>
            <label>Featured Categories Link<input v-model="pageBuilder.home.featured_categories_link" required></label>
            <label>Best Sellers Title<input v-model="pageBuilder.home.best_sellers_title" required></label>
            <label>Best Sellers Link<input v-model="pageBuilder.home.best_sellers_link" required></label>
            <label>Offers Title<input v-model="pageBuilder.home.offers_title" required></label>
            <label>Offers Label<input v-model="pageBuilder.home.offers_label" required></label>
            <label>New Arrivals Title<input v-model="pageBuilder.home.new_arrivals_title" required></label>
            <label>New Arrivals Link<input v-model="pageBuilder.home.new_arrivals_link" required></label>
          </div>
          <label>Hero Address<textarea v-model="pageBuilder.home.hero_address" rows="3" required></textarea></label>

          <div class="repeat-head">
            <h3>Hero Feature Cards</h3>
          </div>
          <div v-for="(feature, index) in pageBuilder.home.hero_features" :key="index" class="builder-link-row">
            <input v-model="feature.label" placeholder="Label">
            <input v-model="feature.icon" placeholder="fa-solid fa-print">
          </div>
        </form>

        <form class="admin-panel page-builder-panel" @submit.prevent="savePageBuilder">
          <div class="panel-head">
            <h2>Footer Content</h2>
            <button class="btn-primary">Save Page Builder</button>
          </div>
          <div class="form-grid">
            <label>Footer Tagline<input v-model="pageBuilder.footer.tagline" required></label>
            <label>WhatsApp URL<input v-model="pageBuilder.footer.whatsapp_url"></label>
            <label>Shop Column Title<input v-model="pageBuilder.footer.shop_title" required></label>
            <label>Support Column Title<input v-model="pageBuilder.footer.support_title" required></label>
            <label>Newsletter Title<input v-model="pageBuilder.footer.newsletter_title" required></label>
            <label>Newsletter Placeholder<input v-model="pageBuilder.footer.newsletter_placeholder" required></label>
          </div>
          <label>Footer Description<textarea v-model="pageBuilder.footer.description" rows="3" required></textarea></label>

          <div class="repeat-head">
            <h3>Shop Links</h3>
            <button type="button" class="btn-light" @click="addBuilderLink(pageBuilder.footer.shop_links)">Add Shop Link</button>
          </div>
          <div v-for="(link, index) in pageBuilder.footer.shop_links" :key="index" class="builder-link-row">
            <input v-model="link.label" placeholder="Label">
            <input v-model="link.url" placeholder="/category/printers">
            <button type="button" class="btn-danger" @click="removeBuilderLink(pageBuilder.footer.shop_links, index)">Remove</button>
          </div>

          <div class="repeat-head">
            <h3>Support Links</h3>
            <button type="button" class="btn-light" @click="addBuilderLink(pageBuilder.footer.support_links)">Add Support Link</button>
          </div>
          <div v-for="(link, index) in pageBuilder.footer.support_links" :key="index" class="builder-link-row">
            <input v-model="link.label" placeholder="Label">
            <input v-model="link.url" placeholder="/account">
            <button type="button" class="btn-danger" @click="removeBuilderLink(pageBuilder.footer.support_links, index)">Remove</button>
          </div>
        </form>
      </section>

      <section v-if="tab === 'catalogues'" class="catalogue-layout">
        <form class="admin-panel catalogue-editor" @submit.prevent="saveCategory">
          <div class="panel-head">
            <h2>{{ editingCategoryId ? 'Edit Category' : 'Add Category' }}</h2>
            <button type="button" class="btn-light" @click="resetCategory">Reset</button>
          </div>
          <div class="form-grid">
            <label>Name<input v-model="categoryForm.name" required placeholder="Printers"></label>
            <label>Slug<input v-model="categoryForm.slug" placeholder="printers"></label>
            <label>Parent
              <select v-model="categoryForm.parent_id">
                <option value="">No parent</option>
                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
              </select>
            </label>
            <label>Image URL<input v-model="categoryForm.image" placeholder="https://..."></label>
            <label>Upload Image<input type="file" accept="image/*" @change="uploadImage($event, 'categories', (url) => (categoryForm.image = url))"></label>
            <label class="check-line"><input v-model="categoryForm.featured" type="checkbox"> Featured</label>
            <label class="check-line"><input v-model="categoryForm.status" type="checkbox"> Active</label>
          </div>
          <label>Description<textarea v-model="categoryForm.description" rows="3"></textarea></label>
          <button class="btn-primary">{{ editingCategoryId ? 'Update Category' : 'Add Category' }}</button>
        </form>

        <form class="admin-panel catalogue-editor" @submit.prevent="saveBrand">
          <div class="panel-head">
            <h2>{{ editingBrandId ? 'Edit Brand' : 'Add Brand' }}</h2>
            <button type="button" class="btn-light" @click="resetBrand">Reset</button>
          </div>
          <div class="form-grid">
            <label>Name<input v-model="brandForm.name" required placeholder="HP"></label>
            <label>Slug<input v-model="brandForm.slug" placeholder="hp"></label>
            <label>Logo URL<input v-model="brandForm.logo" placeholder="https://..."></label>
            <label>Upload Logo<input type="file" accept="image/*" @change="uploadImage($event, 'brands', (url) => (brandForm.logo = url))"></label>
            <label class="check-line"><input v-model="brandForm.featured" type="checkbox"> Featured</label>
            <label class="check-line"><input v-model="brandForm.status" type="checkbox"> Active</label>
          </div>
          <button class="btn-primary">{{ editingBrandId ? 'Update Brand' : 'Add Brand' }}</button>
        </form>

        <div class="admin-panel">
          <h2>Categories</h2>
          <article v-for="category in catalogueCategories.data" :key="category.id" class="admin-list-row">
            <img :src="category.image" :alt="category.name">
            <div><strong>{{ category.name }}</strong><small>{{ category.slug }} · {{ category.products_count || 0 }} products · {{ category.featured ? 'Featured' : 'Not featured' }} · {{ category.status ? 'Active' : 'Hidden' }}</small></div>
            <button class="btn-light" @click="editCategory(category)">Edit</button>
            <button class="btn-danger" @click="deleteCategory(category)">Delete</button>
          </article>
        </div>

        <div class="admin-panel">
          <h2>Brands</h2>
          <article v-for="brand in catalogueBrands.data" :key="brand.id" class="admin-list-row">
            <img :src="brand.logo" :alt="brand.name">
            <div><strong>{{ brand.name }}</strong><small>{{ brand.slug }} · {{ brand.products_count || 0 }} products · {{ brand.status ? 'Active' : 'Hidden' }}</small></div>
            <button class="btn-light" @click="editBrand(brand)">Edit</button>
            <button class="btn-danger" @click="deleteBrand(brand)">Delete</button>
          </article>
        </div>
      </section>

      <section v-if="tab === 'pos'" class="pos-layout">
        <div class="admin-panel">
          <div class="panel-head"><h2>Point of Sale</h2><input v-model="posSearch" placeholder="Search product or SKU" @input="loadPosProducts"></div>
          <div class="pos-products">
            <button v-for="product in posProducts" :key="product.id" class="pos-product" @click="addToPos(product)">
              <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name">
              <span>{{ product.name }}</span>
              <small>{{ product.sku }} · {{ shop.money(product.effective_price) }}</small>
            </button>
          </div>
        </div>

        <div class="admin-panel pos-cart">
          <h2>Receipt</h2>
          <label>Client<select v-model="selectedClientId"><option value="">Walk-in Client</option><option v-for="client in clients.data" :key="client.id" :value="client.id">{{ client.name }} {{ client.email ? `(${client.email})` : '' }}</option></select></label>
          <article v-for="(item, index) in posCart" :key="item.product_id" class="pos-line">
            <div><strong>{{ item.name }}</strong><small>{{ item.sku }}</small></div>
            <input v-model.number="item.quantity" type="number" min="1" :max="item.stock">
            <input v-model.number="item.price" type="number" min="0">
            <button class="icon-btn" @click="removePosItem(index)"><i class="fa-solid fa-xmark"></i></button>
          </article>
          <div class="form-grid">
            <label>Coupon<input v-model="posForm.coupon_code"></label>
            <label>Discount<input v-model.number="posForm.discount_total" type="number" min="0"></label>
            <label>Payment<select v-model="posForm.payment_method"><option value="cash">Cash</option><option value="mpesa">M-Pesa</option><option value="airtel_money">Airtel Money</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option></select></label>
            <label class="check-line"><input v-model="posForm.send_email" type="checkbox"> Email receipt</label>
          </div>
          <div class="receipt-totals"><span>Subtotal</span><b>{{ shop.money(posSubtotal) }}</b><span>Total</span><b>{{ shop.money(posTotal) }}</b></div>
          <button class="btn-primary w-full justify-center" @click="checkoutPos">Complete Sale</button>
        </div>
      </section>

      <section v-if="tab === 'clients'" class="admin-workspace">
        <form class="admin-panel" @submit.prevent="saveClient">
          <h2>Add Client</h2>
          <div class="form-grid">
            <label>Name<input v-model="clientForm.name" required></label>
            <label>Email<input v-model="clientForm.email" type="email"></label>
            <label>Phone<input v-model="clientForm.phone"></label>
            <label>Company<input v-model="clientForm.company"></label>
            <label>Address<input v-model="clientForm.address"></label>
            <label>City<input v-model="clientForm.city"></label>
            <label>County<input v-model="clientForm.county"></label>
          </div>
          <label>Notes<textarea v-model="clientForm.notes"></textarea></label>
          <button class="btn-primary">Save Client</button>
        </form>
        <div class="admin-panel">
          <h2>Clients</h2>
          <article v-for="client in clients.data" :key="client.id" class="admin-list-row no-image">
            <div><strong>{{ client.name }}</strong><small>{{ client.email || 'No email' }} · {{ client.phone || 'No phone' }}</small></div>
          </article>
        </div>
      </section>

      <section v-if="tab === 'invoices'" class="invoice-layout">
        <form class="admin-panel document-creator" @submit.prevent="createDocument">
          <div class="panel-head">
            <h2>Create Invoice / Receipt</h2>
            <select v-model="documentForm.document_type">
              <option value="invoice">Invoice</option>
              <option value="receipt">Receipt</option>
            </select>
          </div>

          <div class="form-grid">
            <label>Saved Client
              <select v-model="documentClientId">
                <option value="">New / Walk-in Client</option>
                <option v-for="client in clients.data" :key="client.id" :value="client.id">{{ client.name }} {{ client.email ? `(${client.email})` : '' }}</option>
              </select>
            </label>
            <label>Payment
              <select v-model="documentForm.payment_method">
                <option value="cash">Cash</option>
                <option value="mpesa">M-Pesa</option>
                <option value="airtel_money">Airtel Money</option>
                <option value="card">Card</option>
                <option value="bank_transfer">Bank Transfer</option>
              </select>
            </label>
          </div>

          <div v-if="!documentClientId" class="form-grid">
            <label>Client Name<input v-model="documentForm.client_name" placeholder="Client name"></label>
            <label>Email<input v-model="documentForm.client_email" type="email" placeholder="client@email.com"></label>
            <label>Phone<input v-model="documentForm.client_phone" placeholder="+254..."></label>
            <label>Address<input v-model="documentForm.client_address" placeholder="Address"></label>
          </div>

          <div class="panel-head document-products-head">
            <h3>Add Products</h3>
            <input v-model="posSearch" placeholder="Search product or SKU" @input="loadPosProducts">
          </div>

          <div class="document-products">
            <button v-for="product in posProducts" :key="product.id" type="button" @click="addToDocument(product)">
              <span>{{ product.name }}</span>
              <small>{{ product.sku }} · {{ shop.money(product.effective_price) }}</small>
            </button>
          </div>

          <div class="document-lines">
            <article v-for="(item, index) in documentItems" :key="item.product_id" class="pos-line">
              <div><strong>{{ item.name }}</strong><small>{{ item.sku }}</small></div>
              <input v-model.number="item.quantity" type="number" min="1" :max="documentForm.document_type === 'receipt' ? item.stock : undefined">
              <input v-model.number="item.price" type="number" min="0">
              <button class="icon-btn" type="button" @click="removeDocumentItem(index)"><i class="fa-solid fa-xmark"></i></button>
            </article>
            <p v-if="!documentItems.length" class="empty-state">Select products above to build the document.</p>
          </div>

          <div class="form-grid">
            <label>Discount<input v-model.number="documentForm.discount_total" type="number" min="0"></label>
            <label class="check-line"><input v-model="documentForm.send_email" type="checkbox"> Email document</label>
          </div>

          <div class="receipt-totals">
            <span>Subtotal</span><b>{{ shop.money(documentSubtotal) }}</b>
            <span>Total</span><b>{{ shop.money(documentTotal) }}</b>
          </div>

          <button class="btn-primary justify-center">{{ documentForm.document_type === 'receipt' ? 'Create Receipt' : 'Create Invoice' }}</button>
        </form>

        <div class="document-side">
          <div class="admin-panel">
            <h2>Invoices & Receipts</h2>
            <article v-for="order in orders.data" :key="order.id" class="admin-list-row no-image">
              <div><strong>{{ order.order_number }}</strong><small>{{ order.full_name }} · {{ shop.money(order.total) }} · {{ order.payment_status }}</small></div>
              <button class="btn-light" @click="previewInvoice(order)">Preview</button>
              <button class="btn-light" @click="emailInvoice(order)">Email</button>
            </article>
            <p v-if="!orders.data.length" class="empty-state">No invoices or receipts yet.</p>
          </div>

          <div v-if="invoice" class="admin-panel invoice-preview">
            <button class="invoice-print-btn btn-light" @click="printInvoice"><i class="fa-solid fa-print"></i> Print</button>

            <div class="invoice-sheet">
              <header class="invoice-hero">
                <div class="invoice-brand">
                  <span class="invoice-logo">CX</span>
                  <div>
                    <strong><span>CORE</span><em>LIX</em></strong>
                    <small>Office Solutions</small>
                  </div>
                </div>
                <div class="invoice-meta">
                  <h2>{{ invoice.title || 'Invoice' }}</h2>
                  <p>Number: {{ invoice.number }}</p>
                  <p>Date: {{ formatDate(invoice.date) }}</p>
                  <p>Status: {{ invoice.payment_status }}</p>
                </div>
              </header>

              <section class="invoice-parties">
                <div>
                  <h3>{{ invoice.title === 'Receipt' ? 'Receipt For' : 'Invoice For' }}</h3>
                  <strong>{{ invoice.client.name }}</strong>
                  <p>{{ invoice.client.phone || '+254 700 123 456' }}</p>
                  <p>{{ invoice.client.email || 'customer@email.com' }}</p>
                  <p>{{ invoice.client.address || 'Bihi Towers, Nairobi' }}</p>
                </div>
                <div>
                  <h3>{{ invoice.title === 'Receipt' ? 'Receipt From' : 'Invoice From' }}</h3>
                  <strong>CORELIX Office Solutions</strong>
                  <p>+254 700 123 456</p>
                  <p>sales@corelix.test</p>
                  <p>Bihi Towers, Moi Avenue, Nairobi</p>
                </div>
              </section>

              <table class="invoice-table">
                <thead>
                  <tr>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in invoice.items" :key="item.sku || item.id">
                    <td>
                      <strong>{{ item.name || item.product_name }}</strong>
                      <small>{{ item.sku }}</small>
                    </td>
                    <td>{{ item.quantity }}</td>
                    <td>{{ shop.money(item.price) }}</td>
                    <td>{{ shop.money(item.total) }}</td>
                  </tr>
                </tbody>
              </table>

              <section class="invoice-bottom">
                <div class="invoice-payment">
                  <h3>Payment Methods</h3>
                  <p>Cash, M-Pesa, Airtel Money, Card, Bank Transfer</p>
                  <p>Payment method: <strong>{{ invoice.payment_method }}</strong></p>
                  <div class="payment-badges">
                    <span>M-Pesa</span>
                    <span>Visa</span>
                    <span>Bank</span>
                  </div>
                  <h3>Comments</h3>
                  <p>Thank you for choosing CORELIX Office Solutions. Goods remain the property of CORELIX until fully paid.</p>
                </div>

                <div class="invoice-summary">
                  <p><span>Subtotal:</span><strong>{{ shop.money(invoice.subtotal) }}</strong></p>
                  <p><span>Discount:</span><strong>{{ shop.money(invoice.discount_total) }}</strong></p>
                  <p><span>Tax VAT:</span><strong>Included</strong></p>
                  <p class="invoice-grand-total"><span>Total:</span><strong>{{ shop.money(invoice.total) }}</strong></p>
                  <div class="invoice-signature">
                    <span>CORELIX</span>
                    <strong>Authorized Signature</strong>
                    <small>Sales Manager</small>
                  </div>
                </div>
              </section>
            </div>
          </div>
        </div>
      </section>
    </template>
  </section>
</template>
