# 🎯 Sleeve - Plan de Implementare Rapid

## 📦 Fișiere Generate - Ce să Copiezi Unde

### Backend (Laravel)

#### 1. Migrații (database/migrations/)
```
✓ 2026_12_12_000002_add_email_verification_and_security.php
```

#### 2. Controllers (app/Http/Controllers/Auth/)
```
✓ AuthController.php
✓ PasswordResetController.php
✓ TwoFactorController.php
```

#### 3. Models (app/Models/)
```
✓ LoginAttempt.php
✓ EmailVerificationToken.php
```

#### 4. Middleware (app/Http/Middleware/)
```
✓ EnsureEmailIsVerified.php
```

#### 5. Mail (app/Mail/)
```
✓ EmailVerificationMail.php
```

#### 6. Email Templates (resources/views/emails/)
```
✓ verify-email.blade.php
```

#### 7. Config (config/)
```
✓ services.php (actualizează cu secțiunile noi)
```

#### 8. Routes (routes/)
```
✓ Adaugă conținutul din auth-routes.php în api.php
```

### Frontend (Vue.js)

#### 1. Componente (src/components/auth/)
```
✓ LoginForm.vue
✓ RegisterForm.vue
✓ Landing.vue
```

#### 2. API Client (src/api/)
```
✓ Vezi exemplele din IMPLEMENTATION_GUIDE.md
```

#### 3. Composables (src/composables/)
```
✓ useAuth.ts (vezi ghidul)
```

## ⚡ Setup Rapid - 10 Pași

### Backend

```bash
# 1. Copiază fișierele generate în directoarele corespunzătoare
cp outputs/*.php sleeve/backend/app/Http/Controllers/Auth/
cp outputs/*Migration*.php sleeve/backend/database/migrations/
cp outputs/LoginAttempt.php sleeve/backend/app/Models/
cp outputs/EmailVerificationToken.php sleeve/backend/app/Models/
cp outputs/EnsureEmailIsVerified.php sleeve/backend/app/Http/Middleware/
cp outputs/EmailVerificationMail.php sleeve/backend/app/Mail/
cp outputs/verify-email.blade.php sleeve/backend/resources/views/emails/

# 2. Actualizează .env
cat >> sleeve/backend/.env << 'EOF'

# hCaptcha
HCAPTCHA_SITE_KEY=your-site-key-here
HCAPTCHA_SECRET=your-secret-here

# Frontend URL (pentru CORS și email links)
FRONTEND_URL=http://localhost:5173

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@sleeve.ro
MAIL_FROM_NAME="Sleeve"
EOF

# 3. Instalează pachetul pentru 2FA
cd sleeve/backend
composer require pragmarx/google2fa

# 4. Rulează migrările
php artisan migrate

# 5. Actualizează routes/api.php
# Adaugă conținutul din auth-routes.php

# 6. Înregistrează middleware-ul în bootstrap/app.php
# Adaugă: ->alias(['verified' => \App\Http\Middleware\EnsureEmailIsVerified::class])

# 7. Test rapid
php artisan route:list --path=auth
```

### Frontend

```bash
# 1. Copiază componentele
mkdir -p sleeve/frontend/src/components/auth
cp outputs/LoginForm.vue sleeve/frontend/src/components/auth/
cp outputs/RegisterForm.vue sleeve/frontend/src/components/auth/
cp outputs/Landing.vue sleeve/frontend/src/components/

# 2. Instalează dependențe suplimentare (dacă lipsesc)
cd sleeve/frontend
pnpm add @lucide/vue

# 3. Creează API client
mkdir -p src/api
# Implementează conform exemplelor din ghid

# 4. Adaugă hCaptcha în index.html
# <script src="https://js.hcaptcha.com/1/api.js" async defer></script>

# 5. Configurează .env
cat > .env.local << 'EOF'
VITE_API_URL=http://localhost:8000
VITE_HCAPTCHA_SITEKEY=your-site-key
EOF

# 6. Test development
pnpm dev
```

## 🔐 Configurare hCaptcha (5 minute)

1. **Creează cont**: https://www.hcaptcha.com/signup
2. **Adaugă site nou**:
   - Domain: `localhost` (dev), `sleeve.ro` (prod)
   - Type: Invisible (recomandat) sau Checkbox
3. **Obține chei**:
   - Site Key → `HCAPTCHA_SITE_KEY`
   - Secret Key → `HCAPTCHA_SECRET`

## 🧪 Testing Quick

### 1. Test Register Flow

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "TestPass123!@#",
    "password_confirmation": "TestPass123!@#",
    "terms_accepted": true,
    "captcha_token": "dev-token"
  }'

# Expected: 201 Created
# Check: Verifică logs/laravel.log pentru email queued
```

### 2. Test Login Flow

```bash
# Trebuie mai întâi să verifici emailul manual în DB
# UPDATE users SET email_verified = 1 WHERE email = 'test@example.com';

curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "TestPass123!@#",
    "captcha_token": "dev-token"
  }'

# Expected: 200 OK + token
```

### 3. Test Protected Endpoint

```bash
TOKEN="your-token-from-login"

curl -X GET http://localhost:8000/api/auth/me \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# Expected: 200 OK + user data
```

## 🚨 Troubleshooting

### "Class not found" errors
```bash
composer dump-autoload
php artisan clear-compiled
php artisan cache:clear
```

### "Table doesn't exist"
```bash
php artisan migrate:fresh
# Atenție: Șterge toate datele!
```

### "CORS errors" în frontend
```bash
# În backend: config/cors.php
'paths' => ['api/*', 'auth/*'],
'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:5173')],
'supports_credentials' => true,
```

### Email-uri nu se trimit
```bash
# Verifică queue worker rulează
php artisan queue:work

# Sau testează cu log driver
# .env: MAIL_MAILER=log
# Check: storage/logs/laravel.log
```

### hCaptcha verification fails
```bash
# Development: Comentează verificarea în AuthController
# Production: Verifică site key și domain match
```

## 📊 Structura Completă a Proiectului

```
sleeve/
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   └── Auth/
│   │   │   │       ├── AuthController.php ⭐ NOU
│   │   │   │       ├── PasswordResetController.php ⭐ NOU
│   │   │   │       └── TwoFactorController.php ⭐ NOU
│   │   │   └── Middleware/
│   │   │       └── EnsureEmailIsVerified.php ⭐ NOU
│   │   ├── Mail/
│   │   │   └── EmailVerificationMail.php ⭐ NOU
│   │   └── Models/
│   │       ├── LoginAttempt.php ⭐ NOU
│   │       ├── EmailVerificationToken.php ⭐ NOU
│   │       └── User.php (actualizat)
│   ├── database/
│   │   └── migrations/
│   │       ├── 0001_01_01_000000_create_users_table.php (existent)
│   │       ├── 2026_12_12_000001_create_jackpot_tables.php (existent)
│   │       └── 2026_12_12_000002_add_email_verification_and_security.php ⭐ NOU
│   ├── resources/
│   │   └── views/
│   │       └── emails/
│   │           └── verify-email.blade.php ⭐ NOU
│   ├── routes/
│   │   └── api.php (actualizat cu rute auth)
│   └── config/
│       └── services.php (actualizat)
│
└── frontend/
    ├── src/
    │   ├── components/
    │   │   ├── auth/
    │   │   │   ├── LoginForm.vue ⭐ NOU
    │   │   │   └── RegisterForm.vue ⭐ NOU
    │   │   └── Landing.vue ⭐ NOU
    │   ├── api/
    │   │   └── client.ts ⭐ NOU
    │   ├── composables/
    │   │   └── useAuth.ts ⭐ NOU
    │   └── screens/
    │       ├── Studio.vue (existent)
    │       ├── Jackpot.vue (existent)
    │       ├── Hub.vue (existent)
    │       └── Tickets.vue (existent)
    └── index.html (adaugă hCaptcha script)
```

## 🎨 Design System - Quick Reference

### Colors
```css
--primary: #fc5024;
--secondary: #ffd60a;
--success: #10b981;
--error: #ef4444;
--bg-dark: #0a0a0a;
--bg-dark-2: #1a1a1a;
```

### Typography
```css
font-family: 'Manrope Variable';
font-sizes: 0.75rem → 5rem;
font-weights: 400, 600, 700, 800;
```

### Spacing
```css
border-radius: 12px (inputs), 16px (cards), 20px (sections);
padding: 1rem, 2rem, 4rem, 8rem;
gap: 0.5rem, 1rem, 2rem;
```

## 📈 Metrici de Monitorizat

După implementare, monitorizează:

1. **Registration Funnel**:
   - Visits to register page
   - Register attempts
   - Email verification rate
   - First login after verification

2. **Security Events**:
   - Failed login attempts per IP
   - Account lockouts
   - Password reset requests
   - 2FA adoption rate

3. **Performance**:
   - API response times (/auth endpoints)
   - Email queue processing time
   - Database query performance

4. **User Experience**:
   - Time to email verification
   - Login success rate
   - Error rates per endpoint

## 🔄 Git Workflow

```bash
# 1. Creează branch pentru feature
git checkout -b feature/authentication-system

# 2. Commitează fișierele
git add .
git commit -m "feat: implement complete authentication system

- Email verification with token
- 2FA support (TOTP)
- Password reset flow
- Login attempt tracking
- hCaptcha integration
- Responsive auth forms
- Animated landing page

Security features:
- Rate limiting on all auth endpoints
- Account locking after failed attempts
- Password strength requirements
- CSRF protection
- XSS prevention"

# 3. Push și creează PR
git push origin feature/authentication-system
```

## 📞 Next Steps După Implementare

1. **Testing complet** - toate flow-urile de autentificare
2. **Security audit** - verifică rate limiting, validări
3. **UI/UX review** - testează pe mobile devices
4. **Performance testing** - load testing pe endpoints
5. **Documentation** - actualizează API docs
6. **Monitoring setup** - configurează alerting
7. **Backup strategy** - automated database backups

## 🎓 Learning Resources

- Laravel Sanctum: https://laravel.com/docs/sanctum
- Vue 3 Composition API: https://vuejs.org/guide/
- hCaptcha Docs: https://docs.hcaptcha.com/
- Google2FA: https://github.com/antonioribeiro/google2fa
- Security Best Practices: OWASP Top 10

## ✅ Definition of Done

- [ ] Toate fișierele copiate și configurate
- [ ] Migrații rulate cu succes
- [ ] Email-uri se trimit (verificat în logs)
- [ ] Register flow funcționează end-to-end
- [ ] Login flow funcționează cu rate limiting
- [ ] 2FA poate fi activat și verificat
- [ ] Password reset funcționează
- [ ] Frontend forms validate corect
- [ ] CAPTCHA este integrat
- [ ] Error handling funcționează
- [ ] Mobile responsive
- [ ] No console errors
- [ ] Security headers configured
- [ ] Documentation updated

---

**Status**: ✨ Ready to Ship  
**Versiune**: 1.0.0  
**Data**: 2026-12-13
