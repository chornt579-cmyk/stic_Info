# ការណែនាំ Deploy គេហទំព័រ STIC Info ដោយឥតគិតថ្លៃ (Render + Neon PostgreSQL)

ឯកសារនេះណែនាំវិធី Deploy គេហទំព័រ **STIC Info (Laravel 13)** ទៅលើ **Render.com** (Docker Free Tier) និង **Neon.tech** (PostgreSQL 16 Free Tier) ដោយ **មិនបាច់មានកាតធនាគារ** និង **មិនលុប Database ចោលក្រោយ 30 ថ្ងៃ**។

---

## ជំហានទី ១៖ បង្កើត Database ឥតគិតថ្លៃនៅលើ Neon.tech (PostgreSQL 16)

1. ចូលទៅ **[https://neon.tech](https://neon.tech)** ហើយចុច **Sign Up** (Login ដោយ Google ឬ GitHub)។
2. បង្កើត Project ថ្មី៖
   - **Project name:** `stic-info`
   - **Postgres version:** `16`
   - **Region:** `AWS Asia Pacific (Singapore) — ap-southeast-1`
3. ពេលចូលដល់ Dashboard របស់ Neon សូមមើលប្រអប់ **Connection Details**៖
   - **បិទ (Turn OFF)** ជម្រើស `Connection pooling` ដើម្បីប្រើ Direct connection (ចាំបាច់សម្រាប់ PostgreSQL migration & `btree_gist`)។
   - ក្នុង Dropdown ជ្រើសយក **`Parameters only`** ដើម្បីមើលតម្លៃ ៤ នេះ៖
     - `PGHOST` (ឧ. `ep-xxxx-xxxx.ap-southeast-1.aws.neon.tech`)
     - `PGDATABASE` (ជាទូទៅ `neondb`)
     - `PGUSER` (ឧ. `neondb_owner`)
     - `PGPASSWORD` (ពាក្យសម្ងាត់ស្វ័យប្រវត្តិរបស់ Neon)

*(រក្សាផ្ទាំង Neon នេះទុកដើម្បី Copy តម្លៃទាំង ៤ ដាក់ចូល Render ក្នុងជំហានទី ២)*

---

## ជំហានទី ២៖ បង្កើត Web Service នៅលើ Render.com

1. ចូលទៅ **[https://render.com](https://render.com)** ហើយចុច **Get Started for Free** (Login ដោយ **GitHub** ដើម្បីភ្ជាប់ Repo ដោយស្វ័យប្រវត្តិ)។
2. នៅលើ Dashboard ចុច **New +** → ជ្រើស **Web Service**។
3. ភ្ជាប់ Repository **`chornt579-cmyk/stic_Info`**។
4. បំពេញព័ត៌មានខាងក្រោម៖
   - **Name:** `stic-info` (URL របស់អ្នកនឹងក្លាយជា `https://stic-info.onrender.com` ឬឈ្មោះស្រដៀងគ្នា)
   - **Region:** `Singapore`
   - **Branch:** `phase-8-gcp-deployment` *(ឬ `main` ក្រោយពេល Merge)*
   - **Language / Runtime:** `Docker`
   - **Instance Type:** `Free` (`$0 / month`)
   - **Health Check Path** *(នៅក្នុង Advanced)*: `/up`
5. ចូលទៅផ្នែក **Environment Variables** ហើយចុច **Add Environment Variable** ដាក់តម្លៃតាមតារាងខាងក្រោម៖

| Key | Value | ចំណាំ |
| :--- | :--- | :--- |
| `APP_NAME` | `STIC Info` | ឈ្មោះគេហទំព័រ |
| `APP_ENV` | `production` | បើក Mode Production |
| `APP_DEBUG` | `false` | បិទ Debug Error ជាសាធារណៈ |
| `APP_KEY` | `base64:...` | ប្រើ Key ចៃដន្យ (32 bytes base64) |
| `APP_URL` | `https://stic-info.onrender.com` | ប្តូរតាម URL ពិតដែល Render ផ្តល់ជូន |
| `APP_TIMEZONE` | `Asia/Phnom_Penh` | ម៉ោងផ្លូវការនៅកម្ពុជា |
| `APP_LOCALE` | `km` | ភាសាខ្មែរជាលំនាំដើម |
| `APP_FALLBACK_LOCALE` | `en` | ភាសាបម្រុង |
| `LOG_CHANNEL` | `stderr` | មើល Log ក្នុង Render Dashboard |
| `LOG_LEVEL` | `warning` | កម្រិត Log |
| `DB_CONNECTION` | `pgsql` | PostgreSQL |
| `DB_HOST` | `តម្លៃ PGHOST ពី Neon` | កុំដាក់ `pooler` |
| `DB_PORT` | `5432` | Port PostgreSQL |
| `DB_DATABASE` | `តម្លៃ PGDATABASE ពី Neon` | ឧ. `neondb` |
| `DB_USERNAME` | `តម្លៃ PGUSER ពី Neon` | ឧ. `neondb_owner` |
| `DB_PASSWORD` | `តម្លៃ PGPASSWORD ពី Neon` | ពាក្យសម្ងាត់ DB |
| `DB_SSLMODE` | `require` | **ចាំបាច់សម្រាប់ Neon** |
| `SESSION_DRIVER` | `database` | រក្សា Session ក្នុង PostgreSQL |
| `SESSION_ENCRYPT` | `true` | អ៊ិនគ្រីប Session |
| `SESSION_SECURE_COOKIE` | `true` | Cookie សម្រាប់ HTTPS |
| `SESSION_SAME_SITE` | `lax` | ការពារ CSRF |
| `CACHE_STORE` | `database` | Cache ក្នុង PostgreSQL |
| `QUEUE_CONNECTION` | `sync` | *(ឬ `database` បើមាន Worker)* |
| `AUDIT_LOG_RETENTION_DAYS` | `90` | រក្សា Audit Log 90 ថ្ងៃ |
| `RUN_MIGRATIONS_ON_BOOT` | `true` | រត់ `migrate --force` ស្វ័យប្រវត្តិពេល Deploy |
| `ADMIN_BOOTSTRAP_NAME` | `STIC Administrator` | ឈ្មោះ Admin ដំបូង |
| `ADMIN_BOOTSTRAP_EMAIL` | `admin@stic.edu.kh` | Email សម្រាប់ Login Admin ដំបូង |
| `ADMIN_BOOTSTRAP_PASSWORD` | `ពាក្យសម្ងាត់រឹងមាំ (យ៉ាងតិច 8 តួ)` | បង្កើត Admin ដំបូងពេល Boot |

6. ចុច **Deploy Web Service** ហើយរង់ចាំ ~4–7 នាទី ដើម្បីឱ្យ Render Build Docker Image និងរត់ Migration លើ Neon!

---

## ជំហានទី ៣៖ ជំហានសុវត្ថិភាពក្រោយ Deploy ជោគជ័យ (ចាំបាច់!)

1. បើក URL របស់អ្នក (ឧ. `https://stic-info.onrender.com`) ហើយសាកល្បង Login ចូល Admin Dashboard ដោយប្រើ `ADMIN_BOOTSTRAP_EMAIL` និង `ADMIN_BOOTSTRAP_PASSWORD`។
2. **លុប `ADMIN_BOOTSTRAP_PASSWORD` និង `ADMIN_BOOTSTRAP_EMAIL` ចេញពី Render Environment Variables** (រួច Save) ដើម្បីកុំឱ្យពាក្យសម្ងាត់ Admin នៅជាប់ក្នុងផ្ទាំង Environment លើ Render។
3. ប្រសិនបើ URL ពិតដែល Render ផ្តល់ជូនខុសពី `https://stic-info.onrender.com` សូមកែតម្លៃ `APP_URL` ឱ្យត្រូវនឹង URL ពិត រួចចុច **Save Changes**។

---

## ជំហានទី ៤៖ បញ្ជីត្រួតពិនិត្យ (Verification Checklist)

- [ ] `https://<your-app>.onrender.com/up` បង្ហាញ HTTP 200 OK
- [ ] `https://<your-app>.onrender.com/api/v1/health` បង្ហាញ `{"status":"healthy"}`
- [ ] ទំព័រដើម, ការប្តូរភាសា (ខ្មែរ / EN) និងការ Login ដំណើរការធម្មតា
- [ ] កាលវិភាគជាប់គ្នា (`08:00–10:00` និង `10:00–12:00`) អនុញ្ញាត ហើយម៉ោងជាន់គ្នាបដិសេធដោយ PostgreSQL GiST
- [ ] ពិនិត្យលើទូរសព្ទ (`375px`) គ្មាន Horizontal Overflow

> **ចំណាំអំពី Free Tier Sleep:** នៅលើ Render Free Tier បើគ្មានអ្នកចូលប្រើ **15 នាទី** Server នឹង Sleep ហើយពេលបើកម្តងទៀតអាចចំណាយពេល ~30–50 វិនាទីដើម្បីដាស់ (បន្ទាប់មកដើរលឿនធម្មតា)។ Database នៅលើ Neon មិនត្រូវបានលុបចោលឡើយ។
