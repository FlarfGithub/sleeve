# Live workspace implementation

## Supported flows

- [Album Engine](album-engine.md) supports verified web sessions at `/workspace/albums`. Importing an approved track and cover into an owned release is explicit. The editor in `/workspace` applies layout, palette, zoom and cue to local A/B renders.
- `/workspace/artist` manages the dedicated public artist page. `/artists/{token}` only links public releases and published events. An artist site is separate from a single Hub publication and from simulated distribution.

- **Demo distribution** is deliberately a simulation. The workspace creates a release and instantly marks it distributed in demo mode across the [40 simulated destinations](../contracts/platforms.json), with no distributor API, external request, credentials, approvals, scheduled delivery or real platform identifiers. Existing drafts can be simulated with one click. The persisted demo milestone is independent of real platform metadata and public Hub visibility.
- After the simulated distribution, the release dashboard provides direct access to Studio, Jackpot, Hub and the artist’s Tickets workspace. Studio accepts rights-approved audio masters and cover artwork. Original source files remain private. Simulated distribution does not publish those files, invent streaming metrics, or generate external streaming URLs.
- Jackpot generates two real 15-second, 1080 × 1920 MP4 videos from the same material. Only their opening motion differs. The dashboard can preview and download completed exports. Render status is polled via one release-scoped batch request and newly completed previews refresh the Hub selector.
- Hub publishes one explicitly approved completed preview via a random share token. An artist can optionally publish direct Spotify, Apple Music and YouTube Music URLs alongside the video. Only canonical HTTPS media URLs on the three fixed platform hosts are accepted. The server does not fetch these URLs, validate the release on the provider, or use any distribution API. Changing the preview or streaming links or unpublishing revokes old public URLs and campaign links. The public page exposes the artist, release title, type and preview URL, never the source master or private export key. An already downloaded copy cannot be revoked.
- Campaign links are bound to an owner-scoped release, completed variant and specific publication. Analytics count GET requests (including repeats and bots), with no raw IP, user agent or referrer stored in the campaign event record. HEAD requests are not counted. Old link records remain in the database; production retention and log redaction are still required.
- Tickets supports independently created, explicitly published **free admission** events with one reservation per verified account, cancellation, capacity enforcement and owner-only lists of reservation references. Reservations are idempotent and do not enter the fixture's paid-ticket or funding tables. Unpublishing is prevented while reservations exist. A date is a calendar date in the application's UTC timezone; the booking window closes after that date. Payment, crowdfunding, organizer cancellation/notification, ticket scanning and settlement are not implemented.
- A fan arriving from an event page can sign in or register, verify email, and return to that event. A strictly validated same-origin event path is stored in the session; arbitrary return URLs are rejected.

## Demo distribution API

- `POST /api/v1/releases` accepts the optional boolean `simulate_distribution`. When true, release creation and simulated distribution happen in one database transaction. Omitting it creates a draft for compatibility.
- `POST /api/v1/releases/{releaseId}/distribution` marks an existing owner-scoped release as simulated-distributed instantly and is idempotent. Both endpoints require an authenticated, verified account and CSRF protection.
- `GET /api/v1/releases` includes the explicit `distribution.mode = simulated`, status, timestamp and simulated platform states. Public Hub publishing and optional real artist-supplied streaming URLs remain separate.

## Run locally

From `frontend/`, run `pnpm install --frozen-lockfile` and `pnpm build:inertia`. From `backend/`, run `composer install` and `php artisan migrate`, then `php artisan serve`. For asynchronous jobs run `php artisan queue:work --timeout=600` in another terminal. FFmpeg and ffprobe must be on the worker's PATH. The application uses the existing Laravel session and CSRF middleware. Use a disposable database for testing; do not reset existing live data.

The local bypass `HCAPTCHA_ALLOW_LOCAL_BYPASS=true` applies only when `APP_ENV=local` and no hCaptcha secret is configured. This is for development only. The default example mail driver logs messages locally. A real verification email requires a mail transport, a valid sender, and an externally reachable configured `APP_URL`.

## Production deployment checklist

- Configure `APP_ENV=production`, `APP_DEBUG=false`, a unique protected `APP_KEY`, HTTPS `APP_URL`, secure host-only session cookies (`SESSION_SECURE_COOKIE=true`), database sessions and a persistent shared cache such as Redis. Configure trusted proxies explicitly for the deployment. Set up TLS at the edge and enforce HTTPS.
- Configure real `HCAPTCHA_SITE_KEY` and `HCAPTCHA_SECRET`, disable local bypass, configure SMTP or a supported transactional mail provider and verify sender/domain DNS. Test registration, verification, reset, delivery failures and MFA enrollment/recovery using production-like configuration. Protect credentials and never use the local mail log in production.
- Deploy web and render workers with private shared media storage, quotas, resource limits, access logging that redacts reset links and public tokens, backups and restore drills. Set `queue retry_after` longer than the worker timeout. Durable object storage integration is still needed before distributed deployment.
- Application responses set `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` and no-store for sensitive routes. HSTS is sent when production sees a secure request. Configure proxy/CDN behavior so that neither private nor revocable public content is cached. An enforced Content Security Policy requires browser testing of Vite/Vue and hCaptcha's documented script, frame, style and connect origins. Do not copy a blanket allowlist into production without verification.
- Verify capacity and render concurrency on PostgreSQL under load. Run dependency and infrastructure scanning, security review, authorization testing and browser accessibility testing before launch. The local automated suite validates SQLite behavior, not a penetration test or production certification.
- Define privacy notice, retention and deletion policies for account data, reservation references, campaign records and infrastructure logs. Add abuse detection and operational monitoring before making public endpoints widely available.

## References used for this implementation

- [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) — default deny, authorization per request and resource-level checks.
- [OWASP Secure HTTP Headers](https://cheatsheetseries.owasp.org/cheatsheets/HTTP_Headers_Cheat_Sheet.html) — response headers and cache policy.
- [Laravel 13 rate limiting](https://laravel.com/php/docs/13.x/rate-limiting) and [database transactions](https://laravel.com/php/docs/13.x/database) — throttling and transactional writes.
- [hCaptcha developer guide](https://docs.hcaptcha.com/) — server-side verification, site/secret configuration and CSP requirements.
- [OWASP Unvalidated Redirects and Forwards](https://cheatsheetseries.owasp.org/cheatsheets/Unvalidated_Redirects_and_Forwards_Cheat_Sheet.html) — explicit external URL allowlist.
- [Amuse Promote](https://support.amuse.io/en/articles/767481-promote) — share-link and artist-page product inspiration; no Amuse API integration or affiliation is implied.
