# CORELIX

CORELIX is a Laravel 12 and Vue 3 ecommerce platform for office technology: printers, desktop computers, laptops, networking equipment, storage devices, gaming accessories, office electronics and printer consumables.

## Stack

- Laravel 12 REST API with Sanctum token authentication
- Vue 3, Composition API, Pinia, Vue Router and Axios
- Tailwind CSS 4 and Font Awesome
- MySQL 8 production schema with indexed product, order, coupon and CMS tables
- Redis-ready cache, sessions and queues

## Local Setup

```bash
composer install
npm install
php artisan migrate:fresh --seed
npm run dev
php artisan serve
```

Seeded local admin login: `admin@corelix.test` / `Corelix@2024`.

## Key Areas

- Storefront homepage with hero banners, featured categories, best sellers, new arrivals, flash offers, brands, testimonials and newsletter form
- Product catalog with filters, sorting, live search suggestions and pagination
- Product detail pages with gallery, specifications, reviews, related products, cart, wishlist and compare actions
- Guest and registered checkout with M-Pesa, Airtel Money, card, bank transfer and cash-on-delivery architecture
- Customer dashboard with orders, wishlist and saved addresses
- Admin APIs for analytics, products, categories, brands, orders, coupons and CMS content

See `DEPLOYMENT.md` for Apache/Nginx production setup, MySQL 8, Redis, queue workers, payment integration notes and security guidance.
