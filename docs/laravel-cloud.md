# Laravel Cloud

Repo-ul are structura clasică Laravel + Inertia: aplicația în rădăcină, Vue în `resources/js`, build-ul în `public/build`.

## Environment

- **Build add-ons:** FFmpeg (planul Growth). Alternativ, descarcă binare statice în `bin/` din build command; `config/media.php` le detectează automat (`bin/ffmpeg`, `bin/ffprobe`) sau folosește `FFMPEG_BINARY` / `FFPROBE_BINARY`.
- **PHP extensions:** `gd` (merch, mockup-uri), `pdo_pgsql`.
- **Database:** Laravel Cloud Postgres; variabilele `DB_*` sunt injectate.
- **Queue:** worker `php artisan queue:work --timeout=600` pe același cluster cu aplicația.
- **Storage:** discul `local` este efemer. Pentru demo rulează o singură instanță, cu workerul pe același cluster. Pentru producție mută fișierele pe un bucket.

## Build command

```sh
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm install --global pnpm@12.29.0
pnpm install --frozen-lockfile
pnpm build
```

## Deploy command

```sh
php artisan migrate --force
php artisan optimize
```

## Variabile

`APP_URL`, `FRONTEND_URL` (aceeași origine), `MAIL_*`, `HCAPTCHA_SITE_KEY`, `HCAPTCHA_SECRET`. Rutele demo (`/demo`, `/album-demo`, `/jackpot-demo`) apar doar cu `APP_ENV=local`/`testing` și nu trebuie expuse public.
