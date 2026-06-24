# CORELIX Deployment

## Production Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `xml`, `zip` and `redis`
- MySQL 8
- Redis for cache, sessions and queues
- Node 22+ and npm for asset builds
- Apache with `mod_rewrite` or Nginx with PHP-FPM
- HTTPS certificate

## Install

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Set these important environment values:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
DB_CONNECTION=mysql
DB_DATABASE=corelix
CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=redis
SANCTUM_STATEFUL_DOMAINS=your-domain.example
```

On shared hosting, keep `CACHE_STORE=file` and `SESSION_DRIVER=file` unless Redis is available and configured. Database sessions require the database connection and the `sessions` table before the first page can render.

## Nginx Example

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.example;
    root /var/www/corelix/public;
    index index.php;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

For Apache, point the virtual host document root to `public/` and enable `mod_rewrite`.

## Operations

- After every code update, run the release commands below before serving the new version. Pulling code without running migrations can leave the database schema behind and cause API failures.

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

- Run `php artisan queue:work --tries=3` under Supervisor.
- Run the scheduler every minute: `* * * * * cd /var/www/corelix && php artisan schedule:run >> /dev/null 2>&1`.
- Configure real merchant credentials by replacing the stub logic in `App\Services\PaymentGatewayService`.
- Uploaded admin images are stored in `public/uploads`; make sure that directory is writable. Use object storage or a CDN later if the catalogue grows heavily.
- Keep `APP_DEBUG=false`, enforce HTTPS and change the seeded admin password immediately.
