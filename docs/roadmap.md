# Sleeve · Roadmap demo

**Traseu de prezentare:** login → album cu două piese → copertă încărcată sau „Make it with Sleeve” → aprobare privată → distribuție simulată → import într-o lansare → export Jackpot → Hub public → rezervare demo.

## Implementat și verificat automat

Rezultate locale: **60 teste PHP (1.066 aserțiuni), 32 teste frontend, build standalone și build Inertia**. Testele backend rulează pe SQLite în memorie.

- **Autentificare:** login/logout web și acces la albume după reconectare; verificarea emailului continuă după login; schimbarea parolei actualizează CSRF pentru următoarea cerere. Testele folosesc CAPTCHA și email simulate, nu servicii externe.
- **Album Engine:** upload și ordine pentru piese, retry fără dubluri, copertă privată, aprobare, distribuție simulată și import explicit al unei piese în Jackpot. Layouturile, titlurile lungi și încadrarea au teste unitare. Editorul are trei preseturi și canvas gol, logo separat, miniatură și export PNG; PNG-ul, layoutul și straturile originale se păstrează privat și se redeschid după refresh. Nu există istoric de revizii.
- **AI:** contractele pentru fal (fundal), Gemini (brief și texte) și Groq (transcriere) sunt testate cu HTTP simulat. Mock nu generează imagini și nu trimite date. Generarea fal din album nu salvează coperta automat.
- **Jackpot și publicare:** repo-ul are export FFmpeg A/B, Hub public, atribuirea vizitelor și rezervări demo. Aceste module rămân pe traseul existent; publicarea nu declanșează automat trei Reels din Album Engine.

## Până la demo

1. **P0 · Repetiție în browser.** Pe PostgreSQL de test, cu worker, verifică desktop și mobil: login → upload final fără conversie → copertă asistată cu titlu lung și logo → export PNG → refresh → aprobare → simulare repetată → import → export MP4 → link public → rezervare cu retry. Include link email din browser delogat și schimbare parolă urmată de logout.
2. **P0 · Integrări live, doar pe staging.** Verifică SMTP și hCaptcha pe hostname-ul final; verifică fal cu un brief aprobat, randarea imaginii în browser (CORS) și limitele de cost. Gemini și Groq se verifică separat, cu date autorizate. Demo-ul trebuie să funcționeze fără aceste chei.
3. **P1 · Închide diferența față de concept.** Păstrează separat reviziile aprobate, adaugă referințe și măști cu test de pixeli protejați, apoi conectează snapshot-ul lansării la cele trei Reels editabile publicate automat. Merch, curator outreach, ad spend și plăți reale nu sunt condiții pentru demo.

[Pornire](../QUICK_START.md) · [Album](album-engine.md) · [Integrări](integrations.md)
