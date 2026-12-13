# Production Deployment Guide - DrawGuess (Laravel)

Follow these steps to deploy DrawGuess to a production server (Ubuntu/Linux recommended).

## 1. Prerequisites
- PHP 8.3+ (with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`) & Composer
- MySQL 8.0+ / MariaDB 10.6+
- Nginx or Apache (pointing document root to `public/`)

## 2. Environment & Application Setup
1. **Install Dependencies**:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
2. **Environment Configuration**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and `DB_*` credentials in `.env`.
3. **Run Migrations & Seeders**:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```
4. **Optimize Caches**:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

## 3. Scheduled Cleanup
Register the Laravel scheduler in cron to run `drawguess:cleanup` hourly:
```bash
* * * * * cd /var/www/drawguess && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Nginx Configuration
Point Nginx `root` to the Laravel `public` directory:

```nginx
server {
    listen 80;
    server_name yourgame.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl;
    server_name yourgame.com;

    ssl_certificate /path/to/fullchain.pem;
    ssl_certificate_key /path/to/privkey.pem;

    root /var/www/drawguess/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
