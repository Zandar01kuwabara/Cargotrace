# Deployment guide

## Environment checklist (production)

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
SANCTUM_STATEFUL_DOMAINS=your-domain.example
DB_CONNECTION=mysql  DB_HOST=...  DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD=...
SESSION_SECURE_COOKIE=true        # when served over HTTPS
SHOW_DEMO_ACCOUNTS=true           # demo site only
GEOCODING_USER_AGENT="CargoTrace/1.0 (you@example.com)"
```

Never commit `.env`. Rotate the demo password (`DEMO_PASSWORD`) if the site is public for long.

## Option A — VPS (Ubuntu 24.04, Nginx + PHP-FPM + MySQL)

```bash
sudo apt install -y nginx mysql-server php8.3-fpm php8.3-{mysql,mbstring,xml,curl,zip,intl,bcmath} composer unzip git nodejs npm
git clone <repo> /var/www/cargotrace && cd /var/www/cargotrace
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate   # edit .env as above
npm ci && npm run build
php artisan migrate --force --seed                 # --seed only for the demo site
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

Nginx: point `root` to `public/`, `try_files $uri $uri/ /index.php?$query_string;`, pass `\.php$` to `php8.3-fpm`. Add HTTPS with certbot.

## Option B — Docker

`docker compose up --build` uses the supplied `Dockerfile` and `docker-compose.yml` (app + MySQL 8). **These files were not executed in the
authoring environment** — if the build fails, fix versions/paths and treat it as part of your own deployment work.

## CI

`.github/workflows/ci.yml` runs `composer install`, `npm run build` and `php artisan test` on every push/PR. It was not executed in the authoring
environment; open a PR on GitHub to see it run.

## Be ready to explain

1. Why is `status` not mass-assignable and how is an invalid transition rejected? (`ShipmentStatus`, `TrackingService`, tests)
2. What happens if you delete the `different:origin_id` rule or the policy check? Which test fails?
3. Why `hasMany` for tracking events/exceptions, `belongsTo` for carrier/customer, and why soft delete only on shipments?
4. How is the delay severity computed (`EtaService`) and how do you change the threshold to your group's value?
5. How does the Blade UI call the API with a session cookie (Sanctum stateful) and why must `SANCTUM_STATEFUL_DOMAINS` be set?
6. How do you prevent SQL injection, XSS and mass assignment in this project?
