# Sleeve · Roadmap

**Următorul pas:** repetă traseul de mai jos în browser, pe o bază de test PostgreSQL, cu workerul pornit. Nu modifica baza de lucru înainte de backup. Bifele indică implementarea, nu livrarea în producție.

## Implementat pe `main`

- [x] **Limbi** · engleză implicit, apoi română, spaniolă și franceză. Selector comun pe site, autentificare, demo, workspace, albume, pagini publice și bilete. Schimbarea e reactivă, fără reîncărcare. În `sleeve.locale` se păstrează doar codul limbii, pe aceeași origine. Conținutul artiștilor nu se traduce.
- [x] **Album Engine** · `/workspace/albums`: bibliotecă privată, copertă, încărcare multiplă, audiție în ordine, redenumire, mutare și ștergere. Editarea anulează aprobarea și simularea.
- [x] **Ordine și reluare audio** · tragere între rânduri sau săgeți. La eroare, „Reia” pornește de la primul fișier neconfirmat, în aceeași pagină. Identificatorul `upload_id` previne duplicarea la repetarea aceleiași cereri. Nu se reiau octeți parțiali sau cozi după refresh.
- [x] **Distribuție** · [40 de destinații](../contracts/platforms.json), căutare și confirmare locală în demo, album și lansare. Nicio piesă trimisă extern. Aprobarea, simularea și publicarea sunt acțiuni diferite.
- [x] **Album → Jackpot** · import explicit într-o lansare proprie. Copii private pentru o piesă și copertă, fără dublare la reimport.
- [x] **Jackpot** · editor cu variante A/B, palete, încadrare, zoom, undo/redo și alegerea segmentului audio. Randarea MP4 folosește FFmpeg local.
- [x] **Site artist** · `/workspace/artist`: profil, publicare și retragere. Site-ul `/artists/{token}` reunește lansările și evenimentele publice.
- [x] **Identitate vizuală** · tranziții între stări, reacții la selecție și redare, ordine animată a pieselor și suport pentru mișcare redusă.
- [x] **Cercetare** · [15 proiecte GitHub, licențe și compatibilitate](github-research.md). Păstrăm Vue, coada Laravel, stocarea privată și FFmpeg.

## Verificat local

- [x] Demo `#studio`, pasul Audio, în browser la 390 și 1280 px: EN implicit, EN → RO → ES → FR cu actualizarea atributului `lang`, fără derulare orizontală la aceste lățimi. FR persistă după refresh; o preferință invalidă revine la EN. Verificarea nu acoperă workspace-ul autentificat.

- [x] 41 teste PHP (814 aserțiuni, SQLite în memorie, coadă sincronă, AI mock), 18 teste frontend, TypeScript și buildurile Vite standalone și Inertia. Inclusiv repetarea unei cereri audio după aprobare, ordinea pieselor și traducerea listei de verificare.
- [ ] PostgreSQL de lucru: backup înainte de `php artisan migrate`, inclusiv migrarea `2026_12_12_000021_add_track_upload_id`. Testele SQLite nu aplică migrările în baza de lucru.

## În ordine

- [ ] **P0 · Verificare integrală:** două piese și o copertă → schimbă ordinea → aprobă → simulează → reîncarcă → importă într-o lansare → exportă A/B → publică un preview în Hub → verifică site-ul ca vizitator → retrage publicarea și verifică linkul vechi.
- [ ] **P0 · Interfață:** verifică același traseu pe mobil și desktop, inclusiv tastatură, titluri lungi, upload întrerupt și mișcare redusă.
- [ ] **P0 · Localizare:** verificare pe fiecare rută și limbă, inclusiv formulare nesalvate și redare. Rămân de verificat validările serverului, e-mailurile și paginile standalone `/album-demo` și `/jackpot-demo`.
- [ ] **P1 · Album:** forma de undă sincronizată cu audiția și cronologia.
- [ ] **P1 · Jackpot și artist:** salvarea unui proiect editabil între sesiuni, apoi alegerea explicită a lansării principale de pe site.

[Pornire](../QUICK_START.md) · [Contract album](album-engine.md) · [Verificări](integrations.md)
