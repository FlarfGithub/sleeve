# Sleeve · Roadmap

**Următorul pas:** repetă traseul de mai jos în browser, pe o bază de test PostgreSQL, cu workerul pornit. Nu modifica baza de lucru înainte de backup. Bifele indică implementarea, nu livrarea în producție.

## Implementat pe `main`

- [x] **Album Engine** · `/workspace/albums`: bibliotecă privată, copertă, încărcare multiplă, audiție în ordine, redenumire, mutare și ștergere. Editarea anulează aprobarea și simularea.
- [x] **Distribuție** · [40 de destinații](../contracts/platforms.json), căutare și confirmare locală în demo, album și lansare. Nicio piesă trimisă extern. Aprobarea, simularea și publicarea sunt acțiuni diferite.
- [x] **Album → Jackpot** · import explicit într-o lansare proprie. Copii private pentru o piesă și copertă, fără dublare la reimport.
- [x] **Jackpot** · editor cu variante A/B, palete, încadrare, zoom, undo/redo și alegerea segmentului audio. Randarea MP4 folosește FFmpeg local.
- [x] **Site artist** · `/workspace/artist`: profil, publicare și retragere. Site-ul `/artists/{token}` reunește lansările și evenimentele publice.
- [x] **Identitate vizuală** · tranziții între stări, reacții la selecție și redare, ordine animată a pieselor și suport pentru mișcare redusă.
- [x] **Cercetare** · [15 proiecte GitHub, licențe și compatibilitate](github-research.md). Păstrăm Vue, coada Laravel, stocarea privată și FFmpeg.

## În ordine

- [ ] **P0 · Verificare integrală:** două piese și o copertă → schimbă ordinea → aprobă → simulează → reîncarcă → importă într-o lansare → exportă A/B → publică un preview în Hub → verifică site-ul ca vizitator → retrage publicarea și verifică linkul vechi.
- [ ] **P0 · Interfață:** verifică același traseu pe mobil și desktop, inclusiv tastatură, titluri lungi, upload întrerupt și mișcare redusă.
- [ ] **P1 · Album:** reluarea fișierelor eșuate, waveform pentru audiție și cronologie, reordonare prin tragere cu alternativa existentă prin butoane.
- [ ] **P1 · Jackpot și artist:** salvarea unui proiect editabil între sesiuni, apoi alegerea explicită a lansării principale de pe site.

[Pornire](../QUICK_START.md) · [Contract album](album-engine.md) · [Verificări](integrations.md)
