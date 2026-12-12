# Sleeve: pornire pe main

Pentru o instalare existentă, păstrează `backend/.env` și `APP_KEY`. Nu rula `composer setup` pe o instalare existentă: generează altă cheie. Comenzile de mai jos pornesc din rădăcina proiectului.

## 1. Pregătire

Ai nevoie de PHP 8.3+, Composer, PDO pentru baza aleasă, GD, fileinfo, Node 24+, pnpm 12, FFmpeg și FFprobe. Pentru un checkout nou fără `.env`, folosește `composer --working-dir=backend setup` o singură dată pentru SQLite și datele demo. Nu folosi comanda pentru a actualiza PostgreSQL.

```sh
composer --working-dir=backend install
pnpm --dir frontend install --frozen-lockfile
pnpm --dir frontend build:inertia
php backend/artisan migrate:status
php backend/artisan migrate --pretend
```

Verifică baza selectată și fă backup înainte de modificări. Pentru PostgreSQL local, `docker compose up -d postgres` pornește doar serverul, nu schimbă conexiunea Laravel. După verificare, aplică migrările cu `php backend/artisan migrate`. Pe o bază locală destinată demonstrației, `php backend/artisan db:seed` adaugă datele Mira Vale. Nu reseta o bază existentă.

## 2. Pornire

```sh
php backend/artisan serve --host=127.0.0.1 --port=8000
```

Pentru fișiere mari folosește în locul comenzii de mai sus `composer --working-dir=backend dev:media` pe portul 8010. În ambele cazuri, folosește aceeași origine pentru browser, `APP_URL` și `FRONTEND_URL`. Cu `QUEUE_CONNECTION=database`, pornește în alt terminal `php backend/artisan queue:work --timeout=600`. Repornește workerul după schimbări de configurare.

## 3. Ce deschizi

| Scop | Adresă pe serverul Laravel |
| --- | --- |
| Site și cont web | `/`, `/register`, `/login`, `/workspace` |
| Evenimente gratuite | `/workspace/tickets` |
| Test fără cont, cu date fictive | `/demo` |
| Album privat în cont | `/workspace/albums` |
| Site-ul artistului | `/workspace/artist` |
| Album în browser | `/album-demo` |
| Două clipuri MP4 reale | `/jackpot-demo` |

Paginile `/demo`, `/album-demo` și `/jackpot-demo` sunt pentru mediul local sau de test. Separat, `pnpm --dir frontend dev` pornește numai interfața demonstrativă cu date în memorie, nu workspace-ul Laravel.

Vezi [integrările și verificarea funcțiilor](docs/integrations.md) pentru email, hCaptcha, AI, fișiere și teste. [Ghidul de dezvoltare](docs/development.md) explică modurile frontend și contractul demonstrativ.
