# Sleeve: context de lucru

Referință: branch `flofy`, commit `8b6e9bb`. Sinteză a cerințelor din Kilo Code pentru acest proiect, confruntată cu sursele și cu execuția locală. La reluare verifică `git status -sb`, `git log -1 --oneline` și modificările ulterioare înainte de a presupune că problemele de mai jos persistă.

## Direcție și limite

- Pe `flofy`, prioritatea este backendul reutilizabil. UI-ul standalone este provizoriu și trebuie să poată fi înlocuit de interfața din `main`. Nu construi logică de domeniu exclusiv în Blade sau Vue.
- Album Engine și Jackpot Engine sunt module distincte. `docs/album-engine.md` explică modurile local (IndexedDB) și API (Sanctum, fișiere private). `ready` reprezintă aprobarea privată, nu distribuție sau publicare. În API, albumele sunt separate de `releases` din demo. Nu există import automat în Jackpot.
- Fără MinIO. Discul `local` e privat, FFmpeg și FFprobe sunt necesare; PostgreSQL 17 în Compose, SQLite în memorie pentru teste. Nu expune API-urile demo sau Jackpot pe internet. Distribuția și plățile sunt simulate.

## Aplicație

- `frontend/src/main.ts`, `inertia.ts` → `App.vue` (Vue 3, TypeScript, Vite). `pnpm dev` este offline cu `contracts/demo.json`. `pnpm dev:api` folosește proxy. `pnpm build:inertia` produce manifestul pentru `/`. În Studio conectat există meniu de cont, editor album și export A/B; tabul Jackpot Vue încă prezintă date demonstrative.
- `backend/routes/api.php` încarcă `routes/auth.php` și `routes/albums.php`. Login, verificare email, resetare parolă, 2FA, Sanctum. Sesiunea temporară are prioritate față de cea persistentă. Nu afișa chei sau tokenuri. Pentru hCaptcha sunt necesare `HCAPTCHA_SITE_KEY`, `HCAPTCHA_SECRET` și un hostname acceptat. Configurează `FRONTEND_URL`, SMTP și workerul înainte de a testa emailurile reale.
- `/album-demo` este editorul standalone; `/api/v1/albums` este API-ul privat. `/jackpot-demo` folosește `/api/demo/v1/releases/{releaseId}/assets` și `/jackpot` sub aceeași lansare. `TimelineCompilerService` → `RenderVariantJob` → `VideoRenderService` → `media_exports`. Vezi `JACKPOT_DEMO_README.md` pentru rețetele efectiv acceptate. Joburi și stare: `/api/demo/v1/jobs/{jobId}`, `/api/demo/v1/jackpot/{projectId}`.
- `POST /api/demo/v1/campaign/links` → `/r/{opaqueId}` → `/fan/{opaqueId}`. `/api/r/` rămâne compatibil. `campaignId` în rezervare leagă evenimentul de bilet în aceeași tranzacție. Nu confunda cu `sourceVideoId` din demo, care indică `jackpot_videos`.
- `AiController` și `FalGateway` sunt separate de randarea locală. Nu trimite materiale sau cereri plătite fără acord.

## Verificare și pornire

- Backend existent: `php artisan migrate` (nu `migrate:fresh`), `composer dev:media` pe 127.0.0.1:8010 pentru fișiere mari, `php artisan queue:work --timeout=600` în terminal separat pentru coadă asincronă. `APP_URL` trebuie să corespundă originii. Nu regenera cheia aplicației.
- Teste: `vendor/bin/phpunit --do-not-cache-result` cu SQLite `:memory:`, HTTP și email simulate. Verificarea video folosește FFprobe, inclusiv 450 cadre la 30 fps, audio, diferența A/B și corpul comun. În `frontend`: `pnpm test`, `pnpm build`, `pnpm build:inertia`. Rezultatele testelor nu certifică integrarea cu provideri live.
