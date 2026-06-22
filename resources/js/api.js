import axios from 'axios';

const api = axios.create({
  baseURL: '/api',
  headers: {
    Accept: 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('corelix_token');
  const cartSession = localStorage.getItem('corelix_cart_session') || crypto.randomUUID();
  localStorage.setItem('corelix_cart_session', cartSession);
  config.headers['X-Cart-Session'] = cartSession;
  if (token) config.headers.Authorization = `Bearer ${token}`;
  if (config.method === 'get') {
    config.headers['Cache-Control'] = 'no-cache';
    config.headers.Pragma = 'no-cache';
  }
  return config;
});

export default api;
