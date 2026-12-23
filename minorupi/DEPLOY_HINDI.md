# MINORUPI Deploy Guide (Simple Hindi)

## A. Vercel par Deploy karna

1. **GitHub repo banayein:** Is code ko ek **private GitHub repo** mein upload/push karein (dhyaan rahe `.env` ya koi secret file repo mein na ho).
2. **Vercel project banayein:** [vercel.com](https://vercel.com) par jaakar **Add New → Project** chuniye aur apna GitHub repo import karein.
3. **Root Directory:** **Root Directory** ko `minorupi` set karein.
4. **Environment Variables set karein** (Vercel → Settings → Environment Variables):
   - `APP_NAME` = `MINORUPI`
   - `APP_ENV` = `production`
   - `APP_URL` = aapka Vercel domain (e.g. `https://minorupi.vercel.app`)
   - `ADMIN_EMAIL` = aapka verified Google email (lowercase)
   - `APP_ENC_KEY` = 64 hex characters (generate: `openssl rand -hex 32`)
   - `SESSION_SECRET` = 64 hex characters (generate: `openssl rand -hex 32`)
   - `CRON_SECRET` = random secret string (`openssl rand -hex 24`)
   - `IMAP_TEST_SECRET` = random secret string (`openssl rand -hex 24`)
   - `FIREBASE_PROJECT_ID` = `gen-lang-client-0632493897`
   - `FIREBASE_DATABASE_ID` = `ai-studio-minorupilandingp-c1c8ae05-751c-4fe2-8cc6-90933a593a04`
   - `FIREBASE_CLIENT_EMAIL` = aapke service account JSON ka `client_email`
   - `FIREBASE_PRIVATE_KEY` = service account JSON ka `private_key` (literal `\n` ke saath)
   - `FIREBASE_WEB_API_KEY`, `FIREBASE_WEB_AUTH_DOMAIN`, `FIREBASE_WEB_APP_ID`, `FIREBASE_STORAGE_BUCKET`, `FIREBASE_MESSAGING_SENDER_ID` = `minorupi/.env.example` se copy karein
5. **Firebase Authorized Domain:** Firebase Console → Authentication → Settings → Authorized domains mein apna Vercel domain add karein.
6. **Firestore Rules & Indexes:**
   - `minorupi/firebase/firestore.rules` strictly **deny-all** (`allow read, write: if false;`) hi rakhein.
   - Composite indexes `minorupi/firebase/firestore.indexes.json` se deploy karein (ya Firestore query error link par click karke ek-click mein banayein).
7. **Background Verify Cron:** [cron-job.org](https://cron-job.org) par har 1 minute ke liye `https://aapka-domain/cron/verify` call set karein header `Authorization: Bearer <CRON_SECRET>` ke saath.

## B. Normal Shared Hosting / VPS par Deploy karna

1. `minorupi/` folder upload karein.
2. Web server ka **DocumentRoot** seedha `minorupi/public` par point karein (taaki `app/` aur `.env` browser se access na ho sakein).
3. `minorupi/.env.example` ko copy karke `minorupi/.env` banayein aur upar ke sabhi secret values bharein.
4. Crontab mein har 1 minute ka rule jodein:
   ```bash
   * * * * * curl -fsS -H "Authorization: Bearer YOUR_CRON_SECRET" https://minorupi.shop/cron/verify >/dev/null
   ```
5. PHP **8.1+**, `curl`, `openssl`, aur `mbstring` extensions enabled rakhein (`ext-imap` ki zaroorat **nahi** hai).

## C. Launch se pehle zaroori check

- Real ₹1–₹2 test payment karke confirm karein: QR scan → exact amount → Gmail verify → `paid` status → webhook signature verification → replay email reject hota hai.
- Dusre Google account se login karke verify karein ki `/admin/` par **404** aata hai aur kisi dusre user ka order dikhta nahi.
- Test ke baad `IMAP_TEST_SECRET` ko khaali kar dein ya hata dein.
- `firestore.rules` aur saare environment secrets ek baar zaroor review kar lein.
