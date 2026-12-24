<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import api from '../api';
import { publishStorefrontUpdate } from '../storefrontSync';
import { useShopStore } from '../stores/shop';

const shop = useShopStore();
const tab = ref('overview');
const dashboard = ref(null);
const products = ref({ data: [] });
const productsLoading = ref(false);
const productsLoadError = ref('');
const catalogueCategories = ref({ data: [] });
const catalogueBrands = ref({ data: [] });
const banners = ref({ data: [] });
const posProducts = ref([]);
const clients = ref({ data: [] });
const orders = ref({ data: [] });
const categories = ref([]);
const brands = ref([]);
const editingId = ref(null);
const savingProduct = ref(false);
const editingCategoryId = ref(null);
const editingBrandId = ref(null);
const brandEditor = ref(null);
const editingBannerId = ref(null);
const editingClientId = ref(null);
const savingBanner = ref(false);
const checkoutSaving = ref(false);
const selectedClientId = ref('');
const documentClientId = ref('');
const posSearch = ref('');
const productSearch = ref('');
const pageBuilderSaving = ref(false);
const promotionalPosters = ref({ data: [] });
const editingPosterId = ref(null);
const posterForm = reactive({
  title: '',
  image: '',
  link_url: '',
  starts_at: '',
  ends_at: '',
  sort_order: 0,
  active: true,
});
const posCart = ref([]);
const selectedPosSizes = reactive({});
const documentItems = ref([]);
const invoice = ref(null);
const invoiceSheet = ref(null);
const downloadingInvoice = ref(false);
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
  shipping_information: '',
  price: '',
  sale_price: '',
  stock_quantity: 0,
  variants: [],
  product_type: '',
  featured: false,
  status: 'active',
  images: [{ image_path: '', alt_text: '', is_primary: true }],
  specifications: [{ attribute: '', value: '' }],
});
const uploadingProductImage = computed(() => productForm.images.some((image) => image.uploading));
const productStockTotal = computed(() => productForm.variants.length
  ? productForm.variants.reduce((sum, variant) => sum + Number(variant.stock_quantity || 0), 0)
  : Number(productForm.stock_quantity || 0));

const categoryForm = reactive({
  parent_id: '',
  name: '',
  slug: '',
  image: '',
  logo: '',
  description: '',
  featured: false,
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
  amount_tendered: 0,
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
    logo: '',
    favicon: '',
    topbar_text: '',
    phone_label: '',
    phone: '',
    search_placeholder: '',
    tagline: '',
    nav_links: [],
    utility_links: [],
  },
  home: {
    usd_kes_rate: 130.19,
    hero_image: '',
    hero_content_override: false,
    hero_title: '',
    hero_subtitle: '',
    hero_description: '',
    hero_women_button_text: '',
    hero_men_button_text: '',
    hero_women_button_url: '',
    hero_men_button_url: '',
    hero_address: '',
    hero_phone_label: '',
    hero_button_text: '',
    hero_features: [
      { label: 'Women', icon: 'fa-solid fa-person-dress' },
      { label: 'Men', icon: 'fa-solid fa-person' },
      { label: 'Activewear', icon: 'fa-solid fa-person-running' },
      { label: 'Sweaters', icon: 'fa-solid fa-shirt' },
    ],
    featured_categories_title: '',
    featured_categories_link: '',
    best_sellers_title: '',
    best_sellers_link: '',
    best_sellers_url: '',
    best_seller_product_ids: [],
    trending_category_ids: [],
    sale_image: '', sale_title: '', sale_description: '', sale_link_url: '', sale_button_text: '', sale_countdown_label: '', marquee_text: '',
    gift_image: '', gift_eyebrow: '', gift_title: '', gift_description: '', gift_button_text: '', gift_button_url: '',
    editorial_cards: [], brand_title: '', brand_cards: [],
    offers_title: '',
    offers_label: '',
    offers_link_text: '', offers_link_url: '',
    new_arrivals_title: '',
    new_arrivals_link: '',
    new_arrivals_eyebrow: '', new_arrivals_url: '',
    new_arrival_product_ids: [],
    colors_eyebrow: '', colors_title: '', closing_image: '', closing_overlay_image: '', closing_eyebrow: '', closing_title: '', closing_button_text: '', closing_button_url: '',
  },
  footer: {
    logo: '',
    tagline: '',
    description: '',
    copyright_text: '',
    powered_by_text: '',
    powered_by_url: '',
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
const posDiscount = computed(() => Math.min(posSubtotal.value, Math.max(0, Number(posForm.discount_total || 0))));
const posTotal = computed(() => Math.max(0, posSubtotal.value - posDiscount.value));
const posChange = computed(() => Math.max(0, Number(posForm.amount_tendered || 0) - posTotal.value));
const posItemCount = computed(() => posCart.value.reduce((sum, item) => sum + Number(item.quantity || 0), 0));
const selectedPosClient = computed(() => clients.value.data?.find((client) => String(client.id) === String(selectedClientId.value)) || null);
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
  await Promise.all([loadDashboard(), loadProducts(), loadCatalogues(), loadBanners(), loadPromotionalPosters(), loadMeta(), loadPosProducts(), loadClients(), loadOrders(), loadPageBuilder()]);
}

async function loadDashboard() {
  dashboard.value = (await api.get('/admin/dashboard')).data;
}

async function loadProducts(page = 1) {
  productsLoading.value = true;
  productsLoadError.value = '';
  try {
    products.value = (await api.get('/admin/products', {
      params: { all: 1, q: productSearch.value.trim() || undefined },
    })).data;
  } catch (err) {
    productsLoadError.value = err.response?.data?.message || 'Products could not be loaded. Refresh the page and try again.';
  } finally {
    productsLoading.value = false;
  }
}

async function searchProducts() {
  await loadProducts(1);
}

async function clearProductSearch() {
  productSearch.value = '';
  await loadProducts(1);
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

async function loadPromotionalPosters() {
  promotionalPosters.value = (await api.get('/admin/promotional-posters')).data;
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
  clients.value = (await api.get('/admin/pos/clients', { params: { all: 1 } })).data;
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
  pageBuilder.header.utility_links = data.header.utility_links || [];
  pageBuilder.home.hero_features = data.home.hero_features || pageBuilder.home.hero_features;
  pageBuilder.home.new_arrival_product_ids = Array.isArray(data.home.new_arrival_product_ids) ? data.home.new_arrival_product_ids : [];
  if (Array.isArray(data.home.trending_category_ids)) {
    pageBuilder.home.trending_category_ids = data.home.trending_category_ids.map(Number);
  } else {
    const homeData = (await api.get('/home')).data;
    pageBuilder.home.trending_category_ids = (homeData.categories || []).slice(0, 4).map((category) => Number(category.id));
  }
  pageBuilder.home.editorial_cards = data.home.editorial_cards || [];
  pageBuilder.home.brand_cards = data.home.brand_cards || [];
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
    shipping_information: '',
    price: '',
    sale_price: '',
    stock_quantity: 0,
    variants: [],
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
    shipping_information: data.shipping_information || '',
    price: data.price,
    sale_price: data.sale_price || '',
    stock_quantity: data.stock_quantity,
    variants: data.variants?.map((variant) => ({ size: variant.size, stock_quantity: variant.stock_quantity })) || [],
    product_type: data.product_type || '',
    featured: data.featured,
    status: data.status,
    images: data.images?.length ? data.images.map((img) => ({ image_path: img.image_path, alt_text: img.alt_text || '', is_primary: img.is_primary })) : [{ image_path: '', alt_text: '', is_primary: true }],
    specifications: data.specifications?.length ? data.specifications.map((spec) => ({ attribute: spec.attribute, value: spec.value })) : [{ attribute: '', value: '' }],
  });
  tab.value = 'products';
}

async function saveProduct() {
  if (savingProduct.value) return;

  clearMessages();
  const isEditing = Boolean(editingId.value);
  const targetPage = isEditing ? products.value.current_page || 1 : 1;
  const payload = {
    ...productForm,
    stock_quantity: productStockTotal.value,
    images: productForm.images.filter((img) => img.image_path),
    specifications: productForm.specifications.filter((spec) => spec.attribute && spec.value),
    variants: productForm.variants.filter((variant) => variant.size.trim()),
  };

  savingProduct.value = true;

  try {
    if (isEditing) {
      const { data } = await api.put(`/admin/products/${editingId.value}`, payload);
      editingId.value = data.id;
      notice.value = 'Product updated and storefront data refreshed.';
    } else {
      await api.post('/admin/products', payload);
      productSearch.value = '';
      notice.value = 'Product added and available to the storefront.';
    }

    publishStorefrontUpdate();
    if (!isEditing) resetProduct();
    await Promise.all([loadProducts(targetPage), loadPosProducts(), loadDashboard()]);
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to save the product. Check the form and try again.';
  } finally {
    savingProduct.value = false;
  }
}

async function deleteProduct(product) {
  if (!confirm(`Delete ${product.name}?`)) return;
  clearMessages();
  try {
    await api.delete(`/admin/products/${product.id}`);
    publishStorefrontUpdate();
    notice.value = 'Product deleted. Historical invoices were preserved.';
    const targetPage = products.value.data?.length === 1 && products.value.current_page > 1
      ? products.value.current_page - 1
      : products.value.current_page || 1;
    await Promise.all([loadProducts(targetPage), loadDashboard(), loadPosProducts()]);
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to delete the product.';
  }
}

function addProductImage() {
  productForm.images.push({ image_path: '', alt_text: '', is_primary: false });
}

function setPrimaryProductImage(index) {
  productForm.images.forEach((image, imageIndex) => {
    image.is_primary = imageIndex === index;
  });
}

function removeProductImage(index) {
  productForm.images.splice(index, 1);

  if (productForm.images.length && !productForm.images.some((image) => image.is_primary)) {
    productForm.images[0].is_primary = true;
  }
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
    notice.value = 'Image uploaded. Save this form to publish the change.';
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to upload image. Use JPG, PNG, WebP, GIF, SVG, AVIF, BMP or ICO under 10MB.';
  } finally {
    event.target.value = '';
  }
}

async function uploadProductImage(event, image) {
  image.uploading = true;

  try {
    await uploadImage(event, 'products', (url) => {
      image.image_path = url;
    });
  } finally {
    image.uploading = false;
  }
}

function addProductSpec() {
  productForm.specifications.push({ attribute: '', value: '' });
}

function addProductSize() {
  productForm.variants.push({ size: '', stock_quantity: 0 });
}

function removeProductSize(index) {
  productForm.variants.splice(index, 1);
}

function resetCategory() {
  editingCategoryId.value = null;
  Object.assign(categoryForm, {
    parent_id: '',
    name: '',
    slug: '',
    image: '',
    logo: '',
    description: '',
    featured: false,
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
    logo: category.logo || '',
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

  publishStorefrontUpdate();
  resetCategory();
  await Promise.all([loadCatalogues(), loadMeta(), loadDashboard()]);
}

async function deleteCategory(category) {
  if (!confirm(`Delete ${category.name}? Products using it may block deletion.`)) return;
  clearMessages();
  await api.delete(`/admin/categories/${category.id}`);
  publishStorefrontUpdate();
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

function startNewBrand() {
  resetBrand();
  nextTick(() => brandEditor.value?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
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
  nextTick(() => brandEditor.value?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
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

  publishStorefrontUpdate();
  resetBrand();
  await Promise.all([loadCatalogues(), loadMeta(), loadDashboard()]);
}

async function deleteBrand(brand) {
  if (!confirm(`Delete ${brand.name}? Products using it may block deletion.`)) return;
  clearMessages();
  await api.delete(`/admin/brands/${brand.id}`);
  publishStorefrontUpdate();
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
  const isEditing = Boolean(editingBannerId.value);

  savingBanner.value = true;
  try {
    if (isEditing) {
      await api.put(`/admin/banners/${editingBannerId.value}`, payload);
      notice.value = 'Homepage slider changes saved.';
    } else {
      await api.post('/admin/banners', payload);
      notice.value = 'Homepage slider added and saved.';
    }

    publishStorefrontUpdate();
    await loadBanners();
    resetBanner();
  } catch (err) {
    error.value = err.response?.data?.message || `Unable to ${isEditing ? 'update' : 'add'} the homepage slider.`;
  } finally {
    savingBanner.value = false;
  }
}

async function deleteBanner(banner) {
  if (!confirm(`Delete slider image "${banner.title}"?`)) return;
  clearMessages();
  await api.delete(`/admin/banners/${banner.id}`);
  publishStorefrontUpdate();
  notice.value = 'Slider image deleted.';
  await loadBanners();
}

function resetPoster() {
  editingPosterId.value = null;
  Object.assign(posterForm, { title: '', image: '', link_url: '', starts_at: '', ends_at: '', sort_order: 0, active: true });
}

function editPoster(poster) {
  clearMessages();
  editingPosterId.value = poster.id;
  posterForm.title = poster.title;
  posterForm.image = poster.image;
  posterForm.link_url = poster.link_url || '';
  posterForm.starts_at = poster.starts_at ? poster.starts_at.slice(0, 16) : '';
  posterForm.ends_at = poster.ends_at ? poster.ends_at.slice(0, 16) : '';
  posterForm.sort_order = poster.sort_order || 0;
  posterForm.active = poster.active;
  tab.value = 'offers';
}

async function savePoster() {
  clearMessages();
  const isEditing = editingPosterId.value;
  const payload = { ...posterForm, active: posterForm.active ? 1 : 0 };
  try {
    if (isEditing) {
      await api.put(`/admin/promotional-posters/${editingPosterId.value}`, payload);
      notice.value = 'Promotional poster updated.';
    } else {
      await api.post('/admin/promotional-posters', payload);
      notice.value = 'Promotional poster created.';
    }
    publishStorefrontUpdate();
    resetPoster();
    await loadPromotionalPosters();
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to save the promotional poster.';
  }
}

async function deletePoster(poster) {
  if (!confirm(`Delete promotional poster "${poster.title}"?`)) return;
  clearMessages();
  try {
    await api.delete(`/admin/promotional-posters/${poster.id}`);
    publishStorefrontUpdate();
    notice.value = 'Promotional poster deleted.';
    await loadPromotionalPosters();
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to delete the promotional poster.';
  }
}

function addBuilderLink(list, defaults = {}) {
  list.push({ label: '', url: '/', icon: '', dropdown: false, ...defaults });
}

function removeBuilderLink(list, index) {
  list.splice(index, 1);
}

function moveBuilderLink(list, index, direction) {
  const targetIndex = index + direction;
  if (targetIndex < 0 || targetIndex >= list.length) return;

  const [link] = list.splice(index, 1);
  list.splice(targetIndex, 0, link);
}

function toggleTrendingCategory(categoryId, checked) {
  const selected = pageBuilder.home.trending_category_ids;
  const id = Number(categoryId);
  if (checked && !selected.includes(id) && selected.length < 4) selected.push(id);
  if (!checked) {
    const index = selected.indexOf(id);
    if (index !== -1) selected.splice(index, 1);
  }
}

async function savePageBuilder() {
  clearMessages();
  pageBuilderSaving.value = true;

  try {
    const { data } = await api.put('/admin/page-builder', pageBuilder);
    Object.assign(pageBuilder.header, data.header);
    Object.assign(pageBuilder.home, data.home);
    Object.assign(pageBuilder.footer, data.footer);
    pageBuilder.header.nav_links = data.header.nav_links || [];
    pageBuilder.header.utility_links = data.header.utility_links || [];
    pageBuilder.home.hero_features = data.home.hero_features || pageBuilder.home.hero_features;
    pageBuilder.home.new_arrival_product_ids = Array.isArray(data.home.new_arrival_product_ids) ? data.home.new_arrival_product_ids : [];
    pageBuilder.home.trending_category_ids = Array.isArray(data.home.trending_category_ids) ? data.home.trending_category_ids.map(Number) : [];
    pageBuilder.home.editorial_cards = data.home.editorial_cards || [];
    pageBuilder.home.brand_cards = data.home.brand_cards || [];
    pageBuilder.footer.shop_links = data.footer.shop_links || [];
    pageBuilder.footer.support_links = data.footer.support_links || [];
    shop.siteContent = data;
    publishStorefrontUpdate();
    notice.value = 'Website changes saved and published.';
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to save the website changes. Check the fields and try again.';
  } finally {
    pageBuilderSaving.value = false;
  }
}

async function saveClient() {
  clearMessages();
  try {
    const { data } = editingClientId.value
      ? await api.patch(`/admin/pos/clients/${editingClientId.value}`, clientForm)
      : await api.post('/admin/pos/clients', clientForm);
    selectedClientId.value = data.id;
    notice.value = editingClientId.value ? 'Client updated.' : 'Client added.';
    resetClient();
    await loadClients();
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to save the client.';
  }
}

function editClient(client) {
  editingClientId.value = client.id;
  Object.keys(clientForm).forEach((key) => (clientForm[key] = client[key] || ''));
}

function resetClient() {
  editingClientId.value = null;
  Object.keys(clientForm).forEach((key) => (clientForm[key] = ''));
}

async function deleteClient(client) {
  if (!confirm(`Delete client ${client.name}?`)) return;
  clearMessages();
  try {
    await api.delete(`/admin/pos/clients/${client.id}`);
    if (String(selectedClientId.value) === String(client.id)) selectedClientId.value = '';
    if (editingClientId.value === client.id) resetClient();
    notice.value = 'Client deleted.';
    await loadClients();
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to delete the client.';
  }
}

function addToPos(product, variant = null) {
  clearMessages();
  if (product.variants?.length && !variant) {
    error.value = `Select a size for ${product.name}.`;
    return;
  }
  const stock = variant ? Number(variant.stock_quantity) : Number(product.stock_quantity);
  if (stock < 1) {
    error.value = `${product.name} is out of stock.`;
    return;
  }
  const existing = posCart.value.find((item) => item.product_id === product.id && item.variant_id === (variant?.id || null));
  if (existing) {
    if (existing.quantity >= existing.stock) {
      error.value = `Only ${existing.stock} unit${existing.stock === 1 ? '' : 's'} of ${existing.name}${existing.size ? ` size ${existing.size}` : ''} are available.`;
      return;
    }
    existing.quantity += 1;
    return;
  }
  posCart.value.push({
    product_id: product.id,
    variant_id: variant?.id || null,
    name: product.name,
    size: variant?.size || '',
    sku: product.sku,
    quantity: 1,
    price: Number(product.effective_price),
    stock,
  });
}

function changePosQuantity(item, change) {
  const next = Math.max(1, Math.min(item.stock, Number(item.quantity || 1) + change));
  item.quantity = next;
}

function validatePosQuantity(item) {
  item.quantity = Math.max(1, Math.min(item.stock, Number(item.quantity || 1)));
}

function quickAddPosProduct() {
  const term = posSearch.value.trim().toLowerCase();
  const product = posProducts.value.find((item) => item.sku.toLowerCase() === term)
    || (posProducts.value.length === 1 ? posProducts.value[0] : null);
  if (!product) return;
  const availableSizes = (product.variants || []).filter((variant) => variant.stock_quantity > 0);
  addToPos(product, product.variants?.length ? (availableSizes.length === 1 ? availableSizes[0] : null) : null);
  posSearch.value = '';
  loadPosProducts();
}

function removePosItem(index) {
  posCart.value.splice(index, 1);
}

function resetPosSale() {
  posCart.value = [];
  selectedClientId.value = '';
  Object.assign(posForm, {
    coupon_code: '',
    discount_total: 0,
    payment_method: 'cash',
    amount_tendered: 0,
    send_email: true,
  });
  clearMessages();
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

  if (posCart.value.some((item) => item.quantity < 1 || item.quantity > item.stock)) {
    error.value = 'Check product quantities. One or more items exceed available stock.';
    return;
  }
  if (posForm.payment_method === 'cash' && Number(posForm.amount_tendered || 0) < posTotal.value) {
    error.value = 'Amount tendered must cover the sale total.';
    return;
  }

  const isOnlineSale = selectedClientId.value === 'online';
  const hasSavedClient = Boolean(selectedClientId.value) && !isOnlineSale;
  const payload = {
    client_id: hasSavedClient ? selectedClientId.value : undefined,
    client: hasSavedClient ? undefined : { name: isOnlineSale ? 'Online Customer' : 'Walk-in Client', email: '', phone: '' },
    sale_channel: isOnlineSale ? 'online' : 'in_store',
    items: posCart.value.map((item) => ({ product_id: item.product_id, variant_id: item.variant_id || undefined, quantity: item.quantity, price: item.price })),
    coupon_code: posForm.coupon_code || undefined,
    discount_total: Number(posForm.discount_total || 0),
    payment_method: posForm.payment_method,
    payment_status: 'paid',
    amount_tendered: posForm.payment_method === 'cash' ? Number(posForm.amount_tendered || 0) : undefined,
    send_email: posForm.send_email,
  };

  checkoutSaving.value = true;
  try {
    const { data } = await api.post('/admin/pos/checkout', payload);
    publishStorefrontUpdate();
    invoice.value = data.invoice;
    posCart.value = [];
    selectedClientId.value = '';
    Object.assign(posForm, { coupon_code: '', discount_total: 0, amount_tendered: 0 });
    notice.value = data.email_sent ? 'Sale completed and receipt emailed.' : 'Sale completed.';
    await Promise.all([loadDashboard(), loadProducts(), loadPosProducts(), loadOrders()]);
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to complete the sale. Check the cart and try again.';
  } finally {
    checkoutSaving.value = false;
  }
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
  publishStorefrontUpdate();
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

async function downloadInvoice() {
  if (!invoice.value || !invoiceSheet.value) return;

  clearMessages();
  downloadingInvoice.value = true;
  try {
    await document.fonts?.ready;
    const [{ default: html2canvas }, { jsPDF }] = await Promise.all([
      import('html2canvas-pro'),
      import('jspdf'),
    ]);
    const canvas = await html2canvas(invoiceSheet.value, {
      backgroundColor: '#ffffff',
      scale: Math.max(2, window.devicePixelRatio || 1),
      useCORS: true,
      logging: false,
    });

    const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4', compress: true });
    const margin = 8;
    const pageWidth = pdf.internal.pageSize.getWidth() - margin * 2;
    const pageHeight = pdf.internal.pageSize.getHeight() - margin * 2;
    let imageHeight = (canvas.height * pageWidth) / canvas.width;
    const image = canvas.toDataURL('image/jpeg', 0.96);

    if (imageHeight > pageHeight) {
      const scale = pageHeight / imageHeight;
      const sw = pageWidth * scale;
      pdf.addImage(image, 'JPEG', margin + (pageWidth - sw) / 2, margin, sw, pageHeight, undefined, 'FAST');
    } else {
      pdf.addImage(image, 'JPEG', margin, margin, pageWidth, imageHeight, undefined, 'FAST');
    }

    const filename = `${invoice.value.title || 'Invoice'}-${invoice.value.number || invoice.value.id || 'document'}`
      .replace(/[^a-z0-9_-]+/gi, '-');
    pdf.save(`${filename}.pdf`);
    notice.value = `${invoice.value.title || 'Invoice'} downloaded as PDF.`;
  } catch (err) {
    error.value = 'Unable to generate the PDF. Please try again or use Print.';
  } finally {
    downloadingInvoice.value = false;
  }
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
      <h1>LUXURY Admin</h1>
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
        <button :class="{ active: tab === 'offers' }" @click="tab = 'offers'"><i class="fa-solid fa-tag"></i> Special Offers</button>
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
          <div class="panel-head"><div><h2>{{ editingId ? 'Edit Product' : 'Add Product' }}</h2><small v-if="editingId">Editing product #{{ editingId }}. Save your changes below.</small><small v-else>Select Edit beside a product below to update it.</small></div><button type="button" class="btn-light" @click="resetProduct">{{ editingId ? 'Stop Editing' : 'Reset' }}</button></div>
          <div class="form-grid">
            <label>Name<input v-model="productForm.name" required></label>
            <label>SKU<input v-model="productForm.sku" required></label>
            <label>Category<select v-model="productForm.category_id" required><option value="">Select</option><option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></label>
            <label>Brand<select v-model="productForm.brand_id" required><option value="">Select</option><option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select></label>
            <label>Price<input v-model="productForm.price" type="number" min="0" required></label>
            <label>Sale Price<input v-model="productForm.sale_price" type="number" min="0"></label>
            <label>Stock<input :value="productForm.variants.length ? productStockTotal : productForm.stock_quantity" type="number" min="0" :disabled="productForm.variants.length > 0" @input="productForm.stock_quantity = Number($event.target.value)"></label>
            <label>Type<input v-model="productForm.product_type" placeholder="jacket, sweater, leggings..."></label>
            <label>Status<select v-model="productForm.status"><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select></label>
            <label class="check-line"><input v-model="productForm.featured" type="checkbox"> Featured</label>
          </div>
          <div class="repeat-head"><h3>Sizes and Stock</h3><button type="button" class="btn-light" @click="addProductSize">Add Size</button></div>
          <p class="admin-help">Enter each size once and set how many pieces are available. Total stock is calculated from these sizes.</p>
          <div v-for="(variant, index) in productForm.variants" :key="index" class="repeat-row two">
            <input v-model="variant.size" placeholder="Size e.g. S, M, 32, One Size" required>
            <input v-model.number="variant.stock_quantity" type="number" min="0" placeholder="Pieces available" required>
            <button type="button" class="btn-light" @click="removeProductSize(index)">Remove</button>
          </div>
          <label>Short Description<textarea v-model="productForm.short_description" rows="2"></textarea></label>

          <div class="product-tab-editor">
            <h3>Product Detail Tabs</h3>
            <label>Description Tab<textarea v-model="productForm.description" rows="5" placeholder="Full product description shown to customers"></textarea></label>

            <div class="repeat-head"><h3>Specifications Tab</h3><button type="button" class="btn-light" @click="addProductSpec">Add Specification</button></div>
            <div v-for="(spec, index) in productForm.specifications" :key="index" class="repeat-row two">
              <input v-model="spec.attribute" placeholder="Feature e.g. Memory">
              <input v-model="spec.value" placeholder="Value e.g. 16GB DDR5">
            </div>

            <label>Shipping Tab<textarea v-model="productForm.shipping_information" rows="4" placeholder="Delivery areas, timelines, charges and collection details"></textarea></label>
            <p class="admin-help"><strong>Reviews Tab:</strong> signed-in customers submit reviews and select a rating from 1 to 5 stars.</p>
          </div>

          <div class="repeat-head"><h3>Product Images</h3><button type="button" class="btn-light" @click="addProductImage">Add Image</button></div>
          <div v-for="(image, index) in productForm.images" :key="index" class="repeat-row product-image-row">
            <input v-model="image.image_path" placeholder="Image URL">
            <input v-model="image.alt_text" placeholder="Alt text">
            <label class="product-image-primary"><input :checked="image.is_primary" type="radio" name="primary-product-image" @change="setPrimaryProductImage(index)"> Primary</label>
            <div class="product-image-upload"><input type="file" accept="image/*" @change="uploadProductImage($event, image)"><small v-if="image.uploading">Uploading image…</small></div>
            <button v-if="productForm.images.length > 1" type="button" class="btn-light product-image-remove" @click="removeProductImage(index)">Remove</button>
          </div>

          <button class="btn-primary" :disabled="savingProduct || uploadingProductImage">{{ uploadingProductImage ? 'Uploading image…' : savingProduct ? 'Saving...' : editingId ? 'Save Product Changes' : 'Add Product' }}</button>
        </form>

        <div class="admin-panel product-list-panel">
          <div class="panel-head product-list-head">
            <div>
              <h2>All Products</h2>
              <small v-if="productsLoadError">Product list unavailable</small>
              <small v-else>{{ products.total || 0 }} product{{ products.total === 1 ? '' : 's' }}</small>
            </div>
            <form class="admin-product-search" @submit.prevent="searchProducts">
              <input v-model="productSearch" type="search" placeholder="Search name, SKU, brand..." aria-label="Search products">
              <button class="btn-light" type="submit">Search</button>
              <button v-if="productSearch" class="btn-light" type="button" @click="clearProductSearch">Clear</button>
            </form>
          </div>
          <div class="admin-product-list">
            <p v-if="productsLoading" class="empty-state">Loading products…</p>
            <p v-else-if="productsLoadError" class="admin-error">{{ productsLoadError }}</p>
            <p v-else-if="!products.data?.length" class="empty-state">No products found.</p>
            <article v-for="product in products.data" :key="product.id" class="admin-list-row">
              <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name">
              <div><strong>{{ product.name }}</strong><small>{{ product.sku }} · {{ product.brand?.name }} · {{ product.status }} · {{ shop.money(product.effective_price) }}</small></div>
              <button class="btn-light" type="button" @click="editProduct(product)">Edit</button>
              <button class="btn-danger" type="button" @click="deleteProduct(product)">Delete</button>
            </article>
          </div>
          <div v-if="products.last_page > 1" class="pager">
            <button type="button" :disabled="products.current_page <= 1" @click="loadProducts(products.current_page - 1)">Previous</button>
            <span>Page {{ products.current_page }} of {{ products.last_page }}</span>
            <button type="button" :disabled="products.current_page >= products.last_page" @click="loadProducts(products.current_page + 1)">Next</button>
          </div>
        </div>
      </section>

      <section v-if="tab === 'page-builder'" class="page-builder-layout">
        <form class="admin-panel page-builder-panel" @submit.prevent="saveBanner">
          <div class="panel-head">
            <h2>{{ editingBannerId ? 'Edit Homepage Slider' : 'Add Homepage Slider' }}</h2>
            <button type="button" class="btn-light" @click="resetBanner">Reset</button>
          </div>
          <p class="form-help">Each active slide uses its own image, title, subtitle, button text and link. Set its display order below.</p>
          <div class="form-grid">
            <label>Title<input v-model="bannerForm.title" required placeholder="New Season Layers"></label>
            <label>Subtitle<input v-model="bannerForm.subtitle" placeholder="Latitude, ThinkPad and Aspire notebooks"></label>
            <label>Image URL<input v-model="bannerForm.image" required placeholder="https://..."></label>
            <label>Upload Image<input type="file" accept="image/*" @change="uploadImage($event, 'banners', (url) => (bannerForm.image = url))"></label>
            <label>Button Text<input v-model="bannerForm.button_text" placeholder="Shop now"></label>
            <label>Button URL<input v-model="bannerForm.button_url" placeholder="/category/activewear"></label>
            <label>Sort Order<input v-model.number="bannerForm.sort_order" type="number" min="0"></label>
            <label>Placement<select v-model="bannerForm.placement"><option value="home_hero">Homepage Hero</option></select></label>
            <label class="check-line"><input v-model="bannerForm.active" type="checkbox"> Active</label>
          </div>
          <div v-if="bannerForm.image" class="slider-preview">
            <img :src="bannerForm.image" :alt="bannerForm.title || 'Slider preview'">
            <div>
              <strong>{{ bannerForm.title || 'Slider title' }}</strong>
              <span>{{ bannerForm.subtitle }}</span>
              <em class="slider-preview-button">{{ bannerForm.button_text || 'Button text' }} →</em>
            </div>
          </div>
          <button class="btn-primary" :disabled="savingBanner">
            {{ savingBanner ? 'Saving...' : editingBannerId ? 'Save Slider Changes' : 'Add Homepage Slider' }}
          </button>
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
            <button class="btn-primary" :disabled="pageBuilderSaving">{{ pageBuilderSaving ? 'Saving...' : 'Save Website Changes' }}</button>
          </div>
          <div class="form-grid">
            <label>Logo URL<input v-model="pageBuilder.header.logo" placeholder="Upload or enter an image URL"></label>
            <label>Upload Logo<input type="file" accept="image/*,.svg,.avif,.bmp,.ico" @change="uploadImage($event, 'branding', (url) => (pageBuilder.header.logo = url))"></label>
            <label>Favicon URL<input v-model="pageBuilder.header.favicon" placeholder="Upload or enter an icon URL"></label>
            <label>Upload Favicon<input type="file" accept="image/*,.svg,.avif,.bmp,.ico" @change="uploadImage($event, 'branding', (url) => (pageBuilder.header.favicon = url))"></label>
            <div v-if="pageBuilder.header.logo" class="branding-preview">
              <span>Logo preview</span>
              <img :src="pageBuilder.header.logo" alt="Uploaded logo preview">
            </div>
            <div v-if="pageBuilder.header.favicon" class="branding-preview favicon-preview">
              <span>Favicon preview</span>
              <img :src="pageBuilder.header.favicon" alt="Uploaded favicon preview">
            </div>
            <label>Top Bar Text<input v-model="pageBuilder.header.topbar_text"></label>
            <label>Phone Label<input v-model="pageBuilder.header.phone_label"></label>
            <label>Phone Number<input v-model="pageBuilder.header.phone"></label>
            <label>Search Placeholder<input v-model="pageBuilder.header.search_placeholder"></label>
            <label>Logo Tagline<input v-model="pageBuilder.header.tagline"></label>
          </div>

          <div class="repeat-head">
            <div><h3>Navigation Links</h3><small>Use the arrows to set the storefront menu order.</small></div>
            <button type="button" class="btn-light" @click="addBuilderLink(pageBuilder.header.nav_links, { icon: 'fa-solid fa-circle' })">Add Nav Link</button>
          </div>
          <div v-for="(link, index) in pageBuilder.header.nav_links" :key="index" class="builder-link-row nav-link-row">
            <input v-model="link.label" placeholder="Label">
            <input v-model="link.url" placeholder="/category/women">
            <input v-model="link.icon" placeholder="fa-solid fa-print">
            <label><input v-model="link.dropdown" type="checkbox"> Dropdown</label>
            <div class="menu-order-controls" :aria-label="`Reorder ${link.label || 'menu item'}`">
              <button type="button" class="btn-light" :disabled="index === 0" title="Move up" @click="moveBuilderLink(pageBuilder.header.nav_links, index, -1)"><i class="fa-solid fa-arrow-up"></i></button>
              <button type="button" class="btn-light" :disabled="index === pageBuilder.header.nav_links.length - 1" title="Move down" @click="moveBuilderLink(pageBuilder.header.nav_links, index, 1)"><i class="fa-solid fa-arrow-down"></i></button>
            </div>
            <button type="button" class="btn-danger" @click="removeBuilderLink(pageBuilder.header.nav_links, index)">Remove</button>
          </div>

          <div class="repeat-head">
            <div><h3>Header Utility Links</h3><small>Small links shown in the top header bar.</small></div>
            <button type="button" class="btn-light" @click="addBuilderLink(pageBuilder.header.utility_links)">Add Utility Link</button>
          </div>
          <div v-for="(link, index) in pageBuilder.header.utility_links" :key="`utility-${index}`" class="builder-link-row">
            <input v-model="link.label" placeholder="Label">
            <input v-model="link.url" placeholder="/account or tel:+254...">
            <button type="button" class="btn-danger" @click="removeBuilderLink(pageBuilder.header.utility_links, index)">Remove</button>
          </div>
        </form>

        <form class="admin-panel page-builder-panel" @submit.prevent="savePageBuilder">
          <div class="panel-head">
            <div><h2>Homepage Content</h2><small>Hero fields here are used as fallbacks when no active slider is available.</small></div>
            <button class="btn-primary" :disabled="pageBuilderSaving">{{ pageBuilderSaving ? 'Saving...' : 'Save Website Changes' }}</button>
          </div>
          <div class="form-grid">
            <label>KSh per USD (display conversion)<input v-model.number="pageBuilder.home.usd_kes_rate" type="number" min="1" step="0.01"><small>USD amounts are estimates; checkout remains in KSh.</small></label>
            <label>Hero Title<input v-model="pageBuilder.home.hero_title"></label>
            <label>Hero Image URL<input v-model="pageBuilder.home.hero_image" placeholder="Leave blank to use the active slider image"></label>
            <label>Upload Hero Image<input type="file" accept="image/*" @change="uploadImage($event, 'banners', (url) => (pageBuilder.home.hero_image = url))"></label>
            <label>Hero Description<input v-model="pageBuilder.home.hero_description"></label>
            <label>Women’s Button Text<input v-model="pageBuilder.home.hero_women_button_text"></label>
            <label>Women’s Button Link<input v-model="pageBuilder.home.hero_women_button_url"></label>
            <label>Men’s Button Text<input v-model="pageBuilder.home.hero_men_button_text"></label>
            <label>Men’s Button Link<input v-model="pageBuilder.home.hero_men_button_url"></label>
          </div>
          <div class="form-grid">
            <label>Hero Subtitle<input v-model="pageBuilder.home.hero_subtitle"></label>
            <label>Hero Phone Label<input v-model="pageBuilder.home.hero_phone_label"></label>
            <label>Hero Button Text<input v-model="pageBuilder.home.hero_button_text"></label>
            <label>Featured Categories Title<input v-model="pageBuilder.home.featured_categories_title"></label>
            <label>Featured Categories Link<input v-model="pageBuilder.home.featured_categories_link"></label>
            <label>Trending Styles Link Text<input v-model="pageBuilder.home.best_sellers_link"></label>
            <label>Trending Styles Link Destination<input v-model="pageBuilder.home.best_sellers_url"></label>
            <label>Offers Title<input v-model="pageBuilder.home.offers_title"></label>
            <label>Offers Eyebrow<input v-model="pageBuilder.home.offers_label"></label>
            <label>Offers Link Text<input v-model="pageBuilder.home.offers_link_text"></label>
            <label>Offers Link URL<input v-model="pageBuilder.home.offers_link_url"></label>
            <label>New Arrivals Title<input v-model="pageBuilder.home.new_arrivals_title"></label>
            <label>New Arrivals Link Text<input v-model="pageBuilder.home.new_arrivals_link"></label>
            <label>New Arrivals Eyebrow<input v-model="pageBuilder.home.new_arrivals_eyebrow"></label>
            <label>New Arrivals Destination<input v-model="pageBuilder.home.new_arrivals_url"></label>
          </div>
          <div class="repeat-head"><div><h3>Sale Feature</h3><small>Edit the campaign image, text, button and countdown label.</small></div></div>
          <div class="form-grid">
            <label>Sale Image URL<input v-model="pageBuilder.home.sale_image" placeholder="Leave blank to reuse the hero image"></label>
            <label>Upload Sale Image<input type="file" accept="image/*" @change="uploadImage($event, 'banners', (url) => (pageBuilder.home.sale_image = url))"></label>
            <label>Sale Heading<input v-model="pageBuilder.home.sale_title"></label>
            <label>Sale Description<textarea v-model="pageBuilder.home.sale_description" rows="3"></textarea></label>
            <label>Sale Button Text<input v-model="pageBuilder.home.sale_button_text"></label>
            <label>Sale Button Link<input v-model="pageBuilder.home.sale_link_url"></label>
            <label>Countdown Label<input v-model="pageBuilder.home.sale_countdown_label"></label>
          </div>
          <div class="repeat-head"><div><h3>Scrolling Marquee</h3><small>This phrase repeats across the homepage.</small></div></div>
          <label>Marquee Text<input v-model="pageBuilder.home.marquee_text"></label>
          <div class="repeat-head"><div><h3>Gift Banner</h3><small>Edit its image, copy and destination.</small></div></div>
          <div class="form-grid">
            <label>Gift Image URL<input v-model="pageBuilder.home.gift_image"></label>
            <label>Upload Gift Image<input type="file" accept="image/*" @change="uploadImage($event, 'banners', (url) => (pageBuilder.home.gift_image = url))"></label>
            <label>Eyebrow<input v-model="pageBuilder.home.gift_eyebrow"></label>
            <label>Title<input v-model="pageBuilder.home.gift_title"></label>
            <label>Description<input v-model="pageBuilder.home.gift_description"></label>
            <label>Button Text<input v-model="pageBuilder.home.gift_button_text"></label>
            <label>Button Link<input v-model="pageBuilder.home.gift_button_url"></label>
          </div>
          <div class="repeat-head">
            <div><h3>Editorial Feature Cards</h3><small>Set image, title, supporting text and destination for each card.</small></div>
            <button type="button" class="btn-light" :disabled="pageBuilder.home.editorial_cards.length >= 4" @click="pageBuilder.home.editorial_cards.push({ eyebrow: '', title: '', image: '', url: '/shop' })">Add Feature Card</button>
          </div>
          <div v-for="(card, index) in pageBuilder.home.editorial_cards" :key="`editorial-${index}`" class="builder-link-row builder-image-row">
            <input v-model="card.eyebrow" placeholder="Eyebrow">
            <input v-model="card.title" placeholder="Title">
            <input v-model="card.image" placeholder="Image URL">
            <input type="file" accept="image/*" :aria-label="`Upload feature image ${index + 1}`" @change="uploadImage($event, 'banners', (url) => (card.image = url))">
            <input v-model="card.url" placeholder="Destination link">
            <button type="button" class="btn-danger" @click="removeBuilderLink(pageBuilder.home.editorial_cards, index)">Remove</button>
          </div>
          <div class="repeat-head">
            <div><h3>Shop By Brand</h3><small>Edit the section title and up to eight tiles. Each tile has a separate background image and logo; only the logo appears over the image.</small></div>
            <button type="button" class="btn-light" :disabled="pageBuilder.home.brand_cards.length >= 8" @click="pageBuilder.home.brand_cards.push({ label: '', image: '', logo: '', url: '/shop' })">Add Brand Card</button>
          </div>
          <label>Section Title<input v-model="pageBuilder.home.brand_title" placeholder="SHOP BY BRAND"></label>
          <div v-for="(card, index) in pageBuilder.home.brand_cards" :key="`brand-card-${index}`" class="brand-card-editor">
            <div class="form-grid">
              <label>Brand name for accessibility<input v-model="card.label" placeholder="Brand name (not shown as text)"></label>
              <label>Destination link<input v-model="card.url" placeholder="/shop"></label>
            </div>
            <div class="brand-card-media-fields">
              <div class="brand-card-upload">
                <label :for="`brand-background-url-${index}`">Tile background image URL</label>
                <input :id="`brand-background-url-${index}`" v-model="card.image" placeholder="Paste an image URL or upload below">
                <input type="file" accept="image/*" :aria-label="`Upload tile background image ${index + 1}`" @change="uploadImage($event, 'brands', (url) => (card.image = url))">
                <img v-if="card.image" :src="card.image" :alt="`Tile background preview for ${card.label || `brand ${index + 1}`}`" loading="lazy">
              </div>
              <div class="brand-card-upload">
                <label :for="`brand-logo-url-${index}`">Brand logo image URL</label>
                <input :id="`brand-logo-url-${index}`" v-model="card.logo" placeholder="Paste a logo URL or upload below">
                <input type="file" accept="image/*" :aria-label="`Upload brand logo ${index + 1}`" @change="uploadImage($event, 'brands', (url) => (card.logo = url))">
                <img v-if="card.logo" class="brand-card-logo-preview" :src="card.logo" :alt="`Logo preview for ${card.label || `brand ${index + 1}`}`" loading="lazy">
              </div>
            </div>
            <div class="brand-card-editor-actions">
              <button type="button" class="btn-light" :disabled="index === 0" :aria-label="`Move ${card.label || `brand ${index + 1}`} up`" @click="moveBuilderLink(pageBuilder.home.brand_cards, index, -1)">Move up</button>
              <button type="button" class="btn-light" :disabled="index === pageBuilder.home.brand_cards.length - 1" :aria-label="`Move ${card.label || `brand ${index + 1}`} down`" @click="moveBuilderLink(pageBuilder.home.brand_cards, index, 1)">Move down</button>
              <button type="button" class="btn-danger" @click="removeBuilderLink(pageBuilder.home.brand_cards, index)">Remove brand tile</button>
            </div>
          </div>
          <div class="repeat-head"><div><h3>Color Section</h3></div></div>
          <div class="form-grid">
            <label>Eyebrow<input v-model="pageBuilder.home.colors_eyebrow"></label>
            <label>Title<input v-model="pageBuilder.home.colors_title"></label>
          </div>
          <div class="repeat-head"><div><h3>Closing Banner</h3><small>Change its background image and call to action.</small></div></div>
          <div class="form-grid">
            <label>Image URL<input v-model="pageBuilder.home.closing_image" placeholder="Leave blank to reuse the hero image"></label>
            <label>Upload Image<input type="file" accept="image/*" @change="uploadImage($event, 'banners', (url) => (pageBuilder.home.closing_image = url))"></label>
            <label>Small Overlay Image URL<input v-model="pageBuilder.home.closing_overlay_image" placeholder="Optional image layered on the right"></label>
            <label>Upload Small Overlay Image<input type="file" accept="image/*" @change="uploadImage($event, 'banners', (url) => (pageBuilder.home.closing_overlay_image = url))"></label>
            <label>Eyebrow<input v-model="pageBuilder.home.closing_eyebrow"></label>
            <label>Title<input v-model="pageBuilder.home.closing_title"></label>
            <label>Button Text<input v-model="pageBuilder.home.closing_button_text"></label>
            <label>Button Link<input v-model="pageBuilder.home.closing_button_url"></label>
          </div>
          <div class="homepage-product-picker">
            <div class="repeat-head">
              <div><h3>Just Landed Products</h3><small>Select up to eight products to show in the Just Landed section. Leave empty to show the newest products.</small></div>
              <span>{{ pageBuilder.home.new_arrival_product_ids.length }}/8 selected</span>
            </div>
            <div class="homepage-product-search">
              <input v-model="productSearch" type="search" placeholder="Search products by name or SKU">
              <button class="btn-light" type="button" @click="searchProducts">Search</button>
            </div>
            <p v-if="!products.data?.length" class="empty-state">No products found.</p>
            <label v-for="product in products.data" :key="product.id" class="homepage-product-option">
              <input
                v-model="pageBuilder.home.new_arrival_product_ids"
                type="checkbox"
                :value="product.id"
                :disabled="!pageBuilder.home.new_arrival_product_ids.includes(product.id) && pageBuilder.home.new_arrival_product_ids.length >= 8"
              >
              <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name">
              <span><strong>{{ product.name }}</strong><small>{{ product.sku }} · {{ shop.money(product.effective_price) }}</small></span>
            </label>
          </div>
          <label>Hero Address<textarea v-model="pageBuilder.home.hero_address" rows="3"></textarea></label>

          <div class="homepage-product-picker homepage-category-picker">
            <div class="repeat-head">
              <div><h3>Trending Styles Categories</h3><small>Choose up to four categories. Use the arrows to set their order. Category photos and logos are edited in Catalogues.</small></div>
              <span>{{ pageBuilder.home.trending_category_ids.length }}/4 selected</span>
            </div>
            <label>Trending Styles title shown on the homepage<input v-model="pageBuilder.home.best_sellers_title" placeholder="TRENDING STYLES"></label>
            <div v-if="pageBuilder.home.trending_category_ids.length" class="trending-category-order">
              <div v-for="(categoryId, index) in pageBuilder.home.trending_category_ids" :key="categoryId" class="trending-category-row">
                <img v-if="categories.find((category) => Number(category.id) === Number(categoryId))?.image" :src="categories.find((category) => Number(category.id) === Number(categoryId)).image" alt="">
                <strong>{{ categories.find((category) => Number(category.id) === Number(categoryId))?.name || `Category ${categoryId}` }}</strong>
                <button type="button" class="btn-light" :disabled="index === 0" :aria-label="`Move category ${index + 1} up`" @click="moveBuilderLink(pageBuilder.home.trending_category_ids, index, -1)">↑</button>
                <button type="button" class="btn-light" :disabled="index === pageBuilder.home.trending_category_ids.length - 1" :aria-label="`Move category ${index + 1} down`" @click="moveBuilderLink(pageBuilder.home.trending_category_ids, index, 1)">↓</button>
                <button type="button" class="btn-danger" @click="toggleTrendingCategory(categoryId, false)">Remove</button>
              </div>
            </div>
            <p v-if="!categories.length" class="empty-state">No categories are available yet. Add categories in Catalogues first.</p>
            <label v-for="category in categories" :key="`trending-${category.id}`" class="homepage-category-option">
              <input
                type="checkbox"
                :checked="pageBuilder.home.trending_category_ids.includes(Number(category.id))"
                :disabled="!pageBuilder.home.trending_category_ids.includes(Number(category.id)) && pageBuilder.home.trending_category_ids.length >= 4"
                @change="toggleTrendingCategory(category.id, $event.target.checked)"
              >
              <span><strong>{{ category.name }}</strong><small>{{ category.logo ? 'Photo and logo ready' : 'Set photo and logo in Catalogues' }}</small></span>
            </label>
          </div>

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
            <button class="btn-primary" :disabled="pageBuilderSaving">{{ pageBuilderSaving ? 'Saving...' : 'Save Website Changes' }}</button>
          </div>
          <div class="form-grid">
            <label>Footer Logo URL<input v-model="pageBuilder.footer.logo" placeholder="Leave blank to use the header logo"></label>
            <label>Upload Footer Logo<input type="file" accept="image/*,.svg,.avif,.bmp,.ico" @change="uploadImage($event, 'branding', (url) => (pageBuilder.footer.logo = url))"></label>
            <label>Footer Tagline<input v-model="pageBuilder.footer.tagline"></label>
            <label>Copyright Text<input v-model="pageBuilder.footer.copyright_text" placeholder="LUXURY. All rights reserved."></label>
            <label>Powered By Text<input v-model="pageBuilder.footer.powered_by_text" placeholder="Powered by LUXURY"></label>
            <label>Powered By Link<input v-model="pageBuilder.footer.powered_by_url" placeholder="https://..."></label>
            <label>WhatsApp URL<input v-model="pageBuilder.footer.whatsapp_url"></label>
            <label>Shop Column Title<input v-model="pageBuilder.footer.shop_title"></label>
            <label>Support Column Title<input v-model="pageBuilder.footer.support_title"></label>
            <label>Newsletter Title<input v-model="pageBuilder.footer.newsletter_title"></label>
            <label>Newsletter Placeholder<input v-model="pageBuilder.footer.newsletter_placeholder"></label>
          </div>
          <label>Footer Description<textarea v-model="pageBuilder.footer.description" rows="3"></textarea></label>

          <div class="repeat-head">
            <h3>Shop Links</h3>
            <button type="button" class="btn-light" @click="addBuilderLink(pageBuilder.footer.shop_links)">Add Shop Link</button>
          </div>
          <div v-for="(link, index) in pageBuilder.footer.shop_links" :key="index" class="builder-link-row">
            <input v-model="link.label" placeholder="Label">
            <input v-model="link.url" placeholder="/category/men">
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
            <label>Name<input v-model="categoryForm.name" required placeholder="Activewear"></label>
            <label>Slug<input v-model="categoryForm.slug" placeholder="activewear"></label>
            <label>Parent
              <select v-model="categoryForm.parent_id">
                <option value="">No parent</option>
                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
              </select>
            </label>
            <label>Image URL<input v-model="categoryForm.image" placeholder="https://..."></label>
            <label>Upload Image<input type="file" accept="image/*" @change="uploadImage($event, 'categories', (url) => (categoryForm.image = url))"></label>
            <label>Logo URL<input v-model="categoryForm.logo" placeholder="Transparent category logo URL"></label>
            <label>Upload Logo<input type="file" accept="image/*,.svg" @change="uploadImage($event, 'categories', (url) => (categoryForm.logo = url))"></label>
            <label class="check-line"><input v-model="categoryForm.featured" type="checkbox"> Show in Trending Styles</label>
            <label class="check-line"><input v-model="categoryForm.status" type="checkbox"> Active</label>
          </div>
          <label>Description<textarea v-model="categoryForm.description" rows="3"></textarea></label>
          <button class="btn-primary">{{ editingCategoryId ? 'Update Category' : 'Add Category' }}</button>
        </form>

        <form ref="brandEditor" class="admin-panel catalogue-editor" @submit.prevent="saveBrand">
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
            <div><strong>{{ category.name }}</strong><small>{{ category.slug }} · {{ category.products_count || 0 }} products · {{ category.featured ? 'Shown in Trending Styles' : 'Not in Trending Styles' }} · {{ category.status ? 'Active' : 'Hidden' }}</small></div>
            <button class="btn-light" @click="editCategory(category)">Edit</button>
            <button class="btn-danger" @click="deleteCategory(category)">Delete</button>
          </article>
        </div>

        <div class="admin-panel">
          <div class="panel-head">
            <h2>Brands</h2>
            <button class="btn-primary" type="button" @click="startNewBrand"><i class="fa-solid fa-plus"></i> Add New Brand</button>
          </div>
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
          <div class="panel-head pos-products-head">
            <div><h2>Point of Sale</h2><small>{{ posProducts.length }} matching product{{ posProducts.length === 1 ? '' : 's' }}</small></div>
            <input v-model="posSearch" type="search" placeholder="Search or scan SKU, then press Enter" @input="loadPosProducts" @keydown.enter.prevent="quickAddPosProduct">
          </div>
          <div class="pos-products">
            <div v-for="product in posProducts" :key="product.id" class="pos-product" :class="{ 'out-of-stock': product.stock_quantity < 1 }">
              <img :src="product.primary_image || product.images?.[0]?.image_path" :alt="product.name">
              <span>{{ product.name }}</span>
              <small>{{ product.sku }} · {{ shop.money(product.effective_price) }}</small>
              <small :class="product.stock_quantity > 0 ? 'pos-stock' : 'pos-stock-empty'">{{ product.stock_quantity > 0 ? `${product.stock_quantity} in stock` : 'Out of stock' }}</small>
              <template v-if="product.variants?.length">
                <select v-model="selectedPosSizes[product.id]" :aria-label="`Choose size for ${product.name}`">
                  <option value="">Choose size</option>
                  <option v-for="variant in product.variants" :key="variant.id" :value="variant.id" :disabled="variant.stock_quantity < 1">{{ variant.size }} · {{ variant.stock_quantity }} available</option>
                </select>
                <button class="btn-light" type="button" :disabled="!selectedPosSizes[product.id]" @click="addToPos(product, product.variants.find((variant) => variant.id === Number(selectedPosSizes[product.id])))">Add Size</button>
              </template>
              <button v-else class="btn-light" type="button" :disabled="product.stock_quantity < 1" @click="addToPos(product)">Add</button>
            </div>
          </div>
          <p v-if="!posProducts.length" class="empty-state">No products match this search.</p>
        </div>

        <div class="admin-panel pos-cart">
          <div class="panel-head"><div><h2>Current Sale</h2><small>{{ posItemCount }} item{{ posItemCount === 1 ? '' : 's' }}</small></div><button v-if="posCart.length" class="btn-light" type="button" @click="resetPosSale">Clear Sale</button></div>
          <label>Client<select v-model="selectedClientId"><option value="">Walk-in Client</option><option value="online">Online Customer</option><option v-for="client in clients.data" :key="client.id" :value="client.id">{{ client.name }} {{ client.email ? `(${client.email})` : '' }}</option></select></label>
          <p v-if="selectedClientId === 'online'" class="pos-client-summary"><i class="fa-solid fa-globe"></i> This sale will be recorded as an online order.</p>
          <p v-if="selectedPosClient" class="pos-client-summary">{{ selectedPosClient.phone || 'No phone' }} · {{ selectedPosClient.email || 'No email' }}</p>
          <p v-if="!posCart.length" class="empty-state pos-empty-cart">Select a product to begin a sale.</p>
          <article v-for="(item, index) in posCart" :key="`${item.product_id}-${item.variant_id || 0}`" class="pos-line">
            <div><strong>{{ item.name }}<template v-if="item.size"> — {{ item.size }}</template></strong><small>{{ item.sku }}</small></div>
            <div class="pos-quantity"><button type="button" @click="changePosQuantity(item, -1)">−</button><input v-model.number="item.quantity" type="number" min="1" :max="item.stock" @change="validatePosQuantity(item)"><button type="button" @click="changePosQuantity(item, 1)">+</button></div>
            <input v-model.number="item.price" type="number" min="0" aria-label="Unit price">
            <strong class="pos-line-total">{{ shop.money(item.quantity * item.price) }}</strong>
            <button class="icon-btn" type="button" title="Remove item" @click="removePosItem(index)"><i class="fa-solid fa-xmark"></i></button>
          </article>
          <div class="form-grid">
            <label>Coupon<input v-model="posForm.coupon_code"></label>
            <label>Manual Discount<input v-model.number="posForm.discount_total" type="number" min="0" :max="posSubtotal"></label>
            <label>Payment<select v-model="posForm.payment_method"><option value="cash">Cash</option><option value="mpesa">M-Pesa</option><option value="airtel_money">Airtel Money</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option></select></label>
            <label class="check-line"><input v-model="posForm.send_email" type="checkbox"> Email receipt</label>
            <label v-if="posForm.payment_method === 'cash'">Amount Tendered<input v-model.number="posForm.amount_tendered" type="number" min="0"></label>
          </div>
          <div class="receipt-totals"><span>Subtotal</span><b>{{ shop.money(posSubtotal) }}</b><span>Discount</span><b>− {{ shop.money(posDiscount) }}</b><span>Total</span><b>{{ shop.money(posTotal) }}</b><template v-if="posForm.payment_method === 'cash'"><span>Change</span><b>{{ shop.money(posChange) }}</b></template></div>
          <button class="btn-primary w-full justify-center" type="button" :disabled="checkoutSaving || !posCart.length" @click="checkoutPos">{{ checkoutSaving ? 'Completing Sale...' : 'Complete Sale' }}</button>
          <div v-if="invoice && !posCart.length" class="pos-sale-complete">
            <i class="fa-solid fa-circle-check"></i>
            <div><strong>{{ invoice.title }} {{ invoice.number }}</strong><small>Total {{ shop.money(invoice.total) }}<template v-if="invoice.change_due"> · Change {{ shop.money(invoice.change_due) }}</template></small></div>
            <button class="btn-light" type="button" @click="tab = 'invoices'">View / Print</button>
          </div>
        </div>
      </section>

      <section v-if="tab === 'clients'" class="admin-workspace">
        <form class="admin-panel" @submit.prevent="saveClient">
          <div class="panel-head"><h2>{{ editingClientId ? 'Edit Client' : 'Add Client' }}</h2><button v-if="editingClientId" class="btn-light" type="button" @click="resetClient">Cancel</button></div>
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
          <button class="btn-primary">{{ editingClientId ? 'Update Client' : 'Save Client' }}</button>
        </form>
        <div class="admin-panel">
          <h2>Clients</h2>
          <article v-for="client in clients.data" :key="client.id" class="admin-list-row no-image">
            <div><strong>{{ client.name }}</strong><small>{{ client.email || 'No email' }} · {{ client.phone || 'No phone' }}</small></div>
            <button class="btn-light" type="button" @click="editClient(client)">Edit</button>
            <button class="btn-danger" type="button" @click="deleteClient(client)">Delete</button>
          </article>
        </div>
      </section>

      <section v-if="tab === 'offers'" class="admin-workspace">
        <form class="admin-panel" @submit.prevent="savePoster">
          <div class="panel-head"><h2>{{ editingPosterId ? 'Edit Promotional Poster' : 'Add Promotional Poster' }}</h2><button v-if="editingPosterId" class="btn-light" type="button" @click="resetPoster">Cancel</button></div>
          <div class="form-grid">
            <label>Poster Title<input v-model="posterForm.title" required placeholder="Seasonal style edit"></label>
            <label>Poster Image URL<input v-model="posterForm.image" required placeholder="Upload or enter an image URL"></label>
            <label>Upload Poster<input type="file" accept="image/*,.svg,.avif,.bmp,.ico" @change="uploadImage($event, 'posters', (url) => (posterForm.image = url))"></label>
            <label>Destination Link<input v-model="posterForm.link_url" placeholder="/shop or https://..."></label>
            <label>Starts At<input v-model="posterForm.starts_at" type="datetime-local" required></label>
            <label>Ends At<input v-model="posterForm.ends_at" type="datetime-local" required></label>
            <label>Display Order<input v-model="posterForm.sort_order" type="number" min="0"></label>
            <label class="check-line"><input v-model="posterForm.active" type="checkbox"> Active</label>
          </div>
          <div v-if="posterForm.image" class="upload-preview"><img :src="posterForm.image" :alt="posterForm.title || 'Poster preview'"></div>
          <button class="btn-primary">{{ editingPosterId ? 'Update Poster' : 'Save Poster' }}</button>
        </form>
        <div class="admin-panel">
          <h2>Promotional Posters</h2>
          <article v-for="poster in promotionalPosters.data" :key="poster.id" class="admin-list-row">
            <img :src="poster.image" :alt="poster.title">
            <div><strong>{{ poster.title }}</strong><small>Starts {{ formatDate(poster.starts_at) }} · Ends {{ formatDate(poster.ends_at) }} · {{ poster.active ? 'Active' : 'Inactive' }}</small></div>
            <button class="btn-light" type="button" @click="editPoster(poster)">Edit</button>
            <button class="btn-danger" type="button" @click="deletePoster(poster)">Delete</button>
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
            <div class="invoice-actions">
              <button class="btn-light" type="button" @click="printInvoice"><i class="fa-solid fa-print"></i> Print</button>
              <button class="btn-light" type="button" :disabled="downloadingInvoice" @click="downloadInvoice"><i class="fa-solid fa-file-arrow-down"></i> {{ downloadingInvoice ? 'Creating PDF...' : 'Download PDF' }}</button>
            </div>

            <div ref="invoiceSheet" class="invoice-sheet">
              <header class="invoice-hero">
                <div class="invoice-brand">
                  <span class="invoice-logo">L</span>
                  <div>
                    <strong><span>LUX</span><em>URY</em></strong>
                    <small>Modern essentials</small>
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
                  <strong>LUXURY Modern Essentials</strong>
                  <p>+254 700 123 456</p>
                  <p>LUXURY · Kenya</p>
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
                  <tr v-for="item in invoice.items" :key="`${item.sku || item.id}-${item.size || ''}`">
                    <td>
                      <strong>{{ item.name || item.product_name }}<template v-if="item.size"> — {{ item.size }}</template></strong>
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
                  <p>Sale channel: <strong>{{ invoice.sale_channel === 'online' ? 'Online' : 'In store' }}</strong></p>
                  <div class="payment-badges">
                    <span>M-Pesa</span>
                    <span>Visa</span>
                    <span>Bank</span>
                  </div>
                  <h3>Comments</h3>
                  <p>Thank you for choosing LUXURY. Items remain the property of LUXURY until fully paid.</p>
                </div>

                <div class="invoice-summary">
                  <p><span>Subtotal:</span><strong>{{ shop.money(invoice.subtotal) }}</strong></p>
                  <p><span>Discount:</span><strong>{{ shop.money(invoice.discount_total) }}</strong></p>
                  <p><span>Tax VAT:</span><strong>Included</strong></p>
                  <p class="invoice-grand-total"><span>Total:</span><strong>{{ shop.money(invoice.total) }}</strong></p>
                  <p v-if="invoice.amount_tendered"><span>Amount Tendered:</span><strong>{{ shop.money(invoice.amount_tendered) }}</strong></p>
                  <p v-if="invoice.change_due"><span>Change:</span><strong>{{ shop.money(invoice.change_due) }}</strong></p>
                  <div class="invoice-signature">
                    <span>LUXURY</span>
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
