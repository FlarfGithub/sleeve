# Development and integration

## One repository, two independent development flows

| Directory | Owner | Purpose |
| --- | --- | --- |
| `frontend/` | Frontend developer | Vue 3, TypeScript, Tailwind, WaveSurfer.js, Inertia adapter; four screens and standalone mock demo |
| `backend/` | Backend developer | Laravel 13, API, database, storage, media jobs and business rules |
| `contracts/` | Both | Shared fixture and agreed data shapes, starting with [`demo.json`](../contracts/demo.json) |
| `compose.yaml`, `demo-assets/` | Backend / shared | PostgreSQL 17, MinIO and licensed local demo media |

Each developer clones the entire repository and installs only their own dependencies. Use separate feature branches, agree shared contract changes first and merge via the independent frontend/backend CI checks. The frontend mock and API use the same `Store` interface in `frontend/src/data.ts`.

## Frontend — standalone demo

Node 24 and pnpm 12 (tested versions).

```sh
cd frontend
pnpm install --frozen-lockfile
pnpm dev
```

Open [localhost:5173](http://localhost:5173). No PHP, Docker, database or API is required. The fixture-backed state is in memory; reload or select Demo local to reset. Included sample audio and fonts work offline after installation.

```sh
pnpm test
pnpm build
pnpm preview
```

The static build lives in `frontend/dist/` and can be served independently.

## Backend — standalone API

PHP 8.3+ (CI uses 8.5), Composer 2 and PDO SQLite for local tests; PDO pgsql, FFmpeg/ffprobe and Docker Compose for the integration stack.

```sh
cd backend
composer setup
composer test
php artisan serve
```

Open [the demo API](http://127.0.0.1:8000/api/demo). No Node or Vue build is required. Setup seeds a local SQLite database. For later updates use `composer install` and `php artisan migrate`.

| Method | Route | Example body |
| --- | --- | --- |
| GET | `/api/demo` | — |
| POST | `/api/demo/publish` | `{}` |
| POST | `/api/demo/demands` | `{"city":"Iași","email":"fan@example.test"}` |
| POST | `/api/demo/reservations` | `{"tierId":3,"sourceVideoId":1}` |

Successful calls return the full current demo state. Read IDs from GET; `sourceVideoId` is optional. Invalid input returns 422; sold-out tiers return 409.

```sh
curl -H 'Accept: application/json' --json '{"tierId":3,"sourceVideoId":1}' http://127.0.0.1:8000/api/demo/reservations
```

## Integration — master-plan stack

1. Start Laravel. To connect a second laptop on a trusted LAN use `php artisan serve --host=0.0.0.0` on the backend laptop.
2. In `frontend/`, run `pnpm dev:api` or `SLEEVE_API=http://IP_LAPTOP_BACKEND:8000 pnpm dev:api`. Vite proxies `/api`; API failures remain visible.
3. For the integrated Laravel + Inertia app run `pnpm build:inertia` in `frontend/` on the backend laptop, then open [localhost:8000](http://127.0.0.1:8000). Rebuild after frontend changes.

For PostgreSQL 17 and MinIO, run `docker compose up -d` from the root. Configure `backend/.env` with these local development values, then run `php artisan migrate --seed` in `backend/`.

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sleeve
DB_USERNAME=sleeve
DB_PASSWORD=sleeve_local
AWS_ACCESS_KEY_ID=sleeve
AWS_SECRET_ACCESS_KEY=sleeve_local
AWS_ENDPOINT=http://127.0.0.1:9000
AWS_BUCKET=sleeve
AWS_USE_PATH_STYLE_ENDPOINT=true
```

Create bucket `sleeve` in the [MinIO console](http://127.0.0.1:9001) and set `FILESYSTEM_DISK=s3` for media integration. Compose pins an S3-compatible MinIO image; override via `MINIO_IMAGE` if needed. Run `php artisan queue:work` when testing media jobs. Keep AI credentials in local backend environment settings and out of Git. The planned canvas dependency `vue-konva` and actual FFmpeg/AI media job integration remain to be implemented.


## Reset and limits

The current API is an unauthenticated local-only scaffold. Use fictional data. Reset only a disposable database with php artisan migrate:fresh --seed (deletes every table). See [product scope](product.md).
