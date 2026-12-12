# Sleeve Studio & Tickets

Un repository, două medii independente. Clonați proiectul integral pe fiecare laptop. Fiecare dezvoltator instalează doar dependențele din directorul lui.

| Responsabil | Lucrează în | Următoarele funcții |
| --- | --- | --- |
| Frontend | `frontend/src/screens/`, `frontend/src/data.ts` | Editor de măști, comparație audio, player vertical, interfață mobilă și merch |
| Backend | `backend/`, `compose.yaml` | Upload MinIO, joburi FFmpeg la −14 LUFS, transcriere și randare A/B |
| Împreună | [contracts/demo.json](contracts/demo.json) | Agreați întâi forma datelor. Adăugați câmpurile în exemplu, apoi implementați separat mockul și API-ul. |

Folosiți câte o ramură pe funcție, de exemplu `codex/frontend-cover` și `codex/backend-media`. Cele două joburi GitHub Actions verifică separat buildurile Vue și testele PHP. Pentru integrare, verificați traseul de mai jos înainte de merge.

## Laptop frontend · Vue 3, TypeScript, Tailwind, WaveSurfer

Mediu testat cu Node 24 și pnpm 12.

```sh
cd frontend
pnpm install --frozen-lockfile
pnpm dev
```

Deschide [demo local](http://localhost:5173). Toate datele rămân în memoria filei. Butonul Demo local sau reîncărcarea paginii restabilește 94%. Fonturile și fragmentul audio sintetizat de 24 s sunt incluse.

- `pnpm test` verifică simulatorul.
- `pnpm build` produce site-ul static în `frontend/dist/`. Servește-l cu `pnpm preview` fără PHP, Docker sau acces la internet după instalare.

## Laptop backend · Laravel 13

PHP 8.3+ cu PDO SQLite, Composer 2. Pentru PostgreSQL instalează și PDO pgsql.

```sh
cd backend
composer setup
composer test
php artisan serve
```

Rulează setup o singură dată la instalare. Generează cheia aplicației, creează SQLite și încarcă exemplul comun. La actualizări folosește `composer install` și `php artisan migrate`. [API-ul](http://127.0.0.1:8000/api/demo) funcționează fără Node sau build Vue. Testele folosesc o bază în memorie.

| Operație | Corp JSON |
| --- | --- |
| GET /api/demo | fără corp |
| POST /api/demo/publish | `{}` |
| POST /api/demo/demands | `{"city":"Iași","email":"fan@example.test"}` |
| POST /api/demo/reservations | `{"tierId":3,"sourceVideoId":1}` |

Toate operațiile reușite întorc starea completă. Folosește ID-urile din GET. Sursa video este opțională. Erorile de validare întorc 422, iar biletele epuizate 409.

```sh
curl -H 'Accept: application/json' --json '{"tierId":3,"sourceVideoId":1}' http://127.0.0.1:8000/api/demo/reservations
```

Pentru reluarea demonstrației pe o bază dedicată, `php artisan migrate:fresh --seed` **șterge toate tabelele bazei configurate** și încarcă din nou datele inițiale.

## Integrare

1. Pornește Laravel. Pentru două laptopuri în rețea privată folosește `php artisan serve --host=0.0.0.0` pe laptopul backend. Păstrează serviciile Docker pe localhost.
2. În frontend rulează `pnpm dev:api` sau `SLEEVE_API=http://IP_LAPTOP_BACKEND:8000 pnpm dev:api`. Vite transmite cererile /api către Laravel. Modul API semnalează erorile de conectare.
3. Pentru varianta Inertia rulează `pnpm build:inertia` pe calculatorul cu Laravel. Scrie în `backend/public/build/`. Deschide [aplicația integrată](http://127.0.0.1:8000). Repetă buildul după modificări Vue.

**Repetiție** — Studio → Publică în demo → Jackpot A → Vezi pagina artistei → Rezervă VIP → Tickets. Pentru confirmare pe două ecrane, deschide și Tickets într-o altă filă conectată la același API. Hub și Tickets recitesc starea la fiecare 3 secunde.

Am ales un comision demo de 5%. Cele 16 bilete Early Bird și 28 General însumează 940 €. Ultimul VIP adaugă 60 €. Confirmarea folosește încasările brute conform planului. După comision rămân 950 €, deci rezultatul după costul sălii este −50 €.

## Infrastructură opțională

Din rădăcină rulează `docker compose up -d`. În `backend/.env` înlocuiește configurația locală cu valorile de mai jos, apoi rulează `php artisan migrate --seed` din backend.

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

Compose folosește PostgreSQL 17 și distribuția pgsty/minio fixată prin digest. Poți schimba imaginea prin MINIO_IMAGE. Pentru integrarea media creează bucketul sleeve în [consola locală](http://127.0.0.1:9001) și setează FILESYSTEM_DISK=s3. Workerul Laravel va porni cu `php artisan queue:work`. Fișierele private din demo-assets/ sunt ignorate de Git.

## Limitele versiunii demo

Un singur artist, o lansare și un concert. API-ul local nu are autentificare. Folosește date fictive și evită expunerea publică. Alegerea fișierului audio și schimbările copertei sunt previzualizări locale. Jackpot folosește două machete și statistici fixe. Masterizarea, măștile AI, generarea video, editorul prin chat, comenzile merch, plățile și distribuția reală rămân de implementat.
