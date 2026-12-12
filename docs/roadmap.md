# Sleeve · Roadmap

**Următorul pas:** repetă traseul de mai jos în browser, pe o bază de test PostgreSQL, cu workerul pornit. Nu modifica baza de lucru înainte de backup. Bifele indică implementarea, nu livrarea în producție.

## Implementat pe `main`

- [x] **Limbi** · engleză implicit, apoi română, spaniolă și franceză. Selector comun pe site, autentificare, demo, workspace, albume, pagini publice și bilete. Schimbarea e reactivă, fără reîncărcare. În `sleeve.locale` se păstrează doar codul limbii, pe aceeași origine. Conținutul artiștilor nu se traduce.
- [x] **Album Engine** · `/workspace/albums`: bibliotecă privată, copertă, încărcare multiplă, audiție în ordine, redenumire, mutare și ștergere. Editarea anulează aprobarea și simularea.
- [x] **Ordine și reluare audio** · tragere între rânduri sau săgeți. La eroare, „Reia” pornește de la primul fișier neconfirmat, în aceeași pagină. Identificatorul `upload_id` previne duplicarea la repetarea aceleiași cereri. Nu se reiau octeți parțiali sau cozi după refresh.
- [x] **Distribuție** · [40 de destinații](../contracts/platforms.json), căutare și confirmare locală în demo, album și lansare. Nicio piesă trimisă extern. Aprobarea, simularea și publicarea sunt acțiuni diferite.
- [x] **Album → Jackpot** · import explicit într-o lansare proprie. Copii private pentru o piesă și copertă, fără dublare la reimport.
- [x] **Jackpot** · editor cu variante A/B, palete, încadrare, zoom, undo/redo și alegerea segmentului audio. Randarea MP4 folosește FFmpeg local.
- [x] **Asistent de lansare** · [Gemini, Groq și fal](ai-workspace.md): brief și texte, transcriere, schiță de copertă. În `mock` se validează intrările fără generare externă. Modul live cere activare pe server și acord pentru fiecare cerere.
- [x] **Album · audiție** · formă de undă calculată local cu FFmpeg, cronologie sincronizată, navigare cu tastatura și bară simplă de rezervă.
- [x] **Jackpot · proiect editabil** · salvare și restaurare explicită a variantei, materialelor, stilului și segmentului audio pentru fiecare lansare. Nu este istoric de versiuni.
- [x] **Site artist** · `/workspace/artist`: profil, publicare și retragere. Site-ul `/artists/{token}` reunește lansările și evenimentele publice.
- [x] **Editor de site** · ultima publicare sau un Hub fixat, paletă și font automate sau manuale, prima secțiune la alegere. Anunț opțional pe sesiune și lansare, căutare concerte și link către magazin extern. Previzualizare înainte de salvare.
- [x] **Temă de lansare** · la publicarea Hub-ului, FFmpeg extrage o culoare din cadrul final (coperta din montaj, dacă există) și estimează intensitatea sunetului din cele 15 s. Nu se publică masterul sau fișierele private. Hub-urile anterioare fără analiză folosesc tema implicită până la republicare.
- [x] **Identitate vizuală** · tranziții între stări, reacții la selecție și redare, ordine animată a pieselor și suport pentru mișcare redusă.
- [x] **Cercetare** · [15 proiecte GitHub, licențe și compatibilitate](github-research.md). Păstrăm Vue, coada Laravel, stocarea privată și FFmpeg.

## Verificat local

- [x] Demo `#studio`, pasul Audio, în browser la 390 și 1280 px: EN implicit, EN → RO → ES → FR cu actualizarea atributului `lang`, fără derulare orizontală la aceste lățimi. FR persistă după refresh; o preferință invalidă revine la EN. Verificarea nu acoperă workspace-ul autentificat.

- [x] 52 teste PHP (965 aserțiuni, SQLite în memorie, coadă sincronă, AI mock), 27 teste frontend, TypeScript și buildurile Vite standalone și Inertia. Inclusiv repetarea unei cereri audio după aprobare, ordinea pieselor și traducerea listei de verificare.
- [x] Site de artist în browser cu date de test: anunț la 390 / 1280 px, căutare fără diacritice și trecere de la roșu la albastru între lansări. Test separat cu MP4 sintetic și sunet pentru extragerea culorii și intensității.
- [ ] PostgreSQL de lucru: backup înainte de `php artisan migrate`, inclusiv `000021_add_track_upload_id`, `000025_create_jackpot_drafts` și `000030_add_artist_design`. Testele SQLite nu aplică migrările în baza de lucru.

## În ordine

- [ ] **P0 · Verificare integrală:** două piese și o copertă → schimbă ordinea → aprobă → simulează → reîncarcă → importă într-o lansare → exportă A/B → publică un preview în Hub → verifică site-ul ca vizitator → retrage publicarea și verifică linkul vechi.
- [ ] **P0 · Interfață:** verifică același traseu pe mobil și desktop, inclusiv tastatură, titluri lungi, upload întrerupt și mișcare redusă.
- [ ] **P0 · Localizare:** verificare pe fiecare rută și limbă, inclusiv formulare nesalvate și redare. Rămân de verificat validările serverului, e-mailurile și paginile standalone `/album-demo` și `/jackpot-demo`.
- [ ] **P0 · AI live:** înlocuire chei, limite de cost, verificare cu date aprobate și acord explicit. Testele cu HTTP simulat nu confirmă disponibilitatea furnizorilor.
- [ ] **P1 · Merch:** catalog propriu per lansare, machete de produs, prețuri, stoc și ridicare la concert. Momentan achiziția are loc la magazinul extern.
- [ ] **P1 · Editor:** reordonarea tuturor secțiunilor, personalizare pe blocuri și versiuni de proiect. Tema automată nu clasifică genul muzical.

[Pornire](../QUICK_START.md) · [Contract album](album-engine.md) · [Verificări](integrations.md)
