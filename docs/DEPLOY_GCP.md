# ការណែនាំ Deploy គេហទំព័រ STIC Info ទៅ Google Cloud (Cloud Run + Cloud SQL PostgreSQL)

ឯកសារនេះណែនាំជាជំហានៗសម្រាប់ Deploy ប្រព័ន្ធ **STIC Info (Laravel 13)** ទៅលើ **Google Cloud Run** ជាមួយ **Cloud SQL for PostgreSQL 16** នៅតំបន់ **`asia-southeast1` (Singapore)** ដោយអនុវត្តតាមគោលការណ៍សុវត្ថិភាពក្នុង `AGENTS.md`។

> **ចំណាំ៖** ពាក្យបញ្ជាទាំងអស់ខាងក្រោមអាច Copy-Paste ទៅ Run ផ្ទាល់នៅក្នុង **Google Cloud Shell** (https://shell.cloud.google.com) ដោយមិនចាំបាច់ដំឡើង Docker ឬ PHP លើម៉ាស៊ីន Windows ផ្ទាល់ឡើយ។

---

## ជំហានទី ១៖ កំណត់អថេរ និងបើកសេវាកម្ម Google Cloud APIs

បើក Google Cloud Shell ហើយ Clone branch `phase-8-gcp-deployment` (ឬ `main` បន្ទាប់ពី merge)៖

```bash
export PROJECT_ID="YOUR_GCP_PROJECT_ID"
export REGION="asia-southeast1"
export REPO_NAME="stic-info"
export SERVICE_NAME="stic-info-web"
export DB_INSTANCE="stic-info-db"
export DB_NAME="stic_info"
export DB_USER="stic_app"
export RUNTIME_SA_NAME="stic-info-runner"
export RUNTIME_SA_EMAIL="${RUNTIME_SA_NAME}@${PROJECT_ID}.iam.gserviceaccount.com"

gcloud config set project "${PROJECT_ID}"
gcloud config set run/region "${REGION}"

gcloud services enable \
  run.googleapis.com \
  sqladmin.googleapis.com \
  cloudbuild.googleapis.com \
  artifactregistry.googleapis.com \
  secretmanager.googleapis.com \
  cloudscheduler.googleapis.com \
  iam.googleapis.com
```

---

## ជំហានទី ២៖ បង្កើត Artifact Registry Repository

```bash
gcloud artifacts repositories create "${REPO_NAME}" \
  --repository-format=docker \
  --location="${REGION}" \
  --description="STIC Info Laravel container images"
```

---

## ជំហានទី ៣៖ បង្កើត Cloud SQL (PostgreSQL 16) + Automated Backups

- `db-f1-micro`: សន្សំថ្លៃ សមស្របសម្រាប់សាកល្បង ឬអ្នកប្រើតិច
- `db-g1-small` ឬខ្ពស់ជាងនេះ: សម្រាប់ Production ផ្លូវការ
- `--backup-start-time=19:00` UTC ត្រូវនឹងម៉ោង **02:00 ទៀបភ្លឺ (`Asia/Phnom_Penh`)** និងរក្សា Backup ទុក **30 ថ្ងៃ** តាម `AGENTS.md §6.2`។

```bash
gcloud sql instances create "${DB_INSTANCE}" \
  --database-version=POSTGRES_16 \
  --tier=db-f1-micro \
  --region="${REGION}" \
  --storage-type=SSD \
  --storage-size=10GB \
  --storage-auto-increase \
  --backup-start-time=19:00 \
  --retained-backups-count=30 \
  --enable-point-in-time-recovery

gcloud sql databases create "${DB_NAME}" \
  --instance="${DB_INSTANCE}"

# បង្កើតពាក្យសម្ងាត់សុវត្ថិភាពសម្រាប់ Database User
export DB_PASSWORD="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 24)"

gcloud sql users create "${DB_USER}" \
  --instance="${DB_INSTANCE}" \
  --password="${DB_PASSWORD}"
```

បង្កើត Extension `btree_gist` និងផ្តល់សិទ្ធិដល់ `stic_app` ដើម្បីធានាថា Migration `no_teacher_overlap` ដំណើរការដោយគ្មានបញ្ហាសិទ្ធិ៖

```bash
gcloud sql connect "${DB_INSTANCE}" --user=postgres --database="${DB_NAME}"
```

ពេលចូលដល់ prompt `stic_info=>` សូម run៖

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;
GRANT ALL PRIVILEGES ON DATABASE stic_info TO stic_app;
GRANT ALL ON SCHEMA public TO stic_app;
\q
```

---

## ជំហានទី ៤៖ រក្សាទុក Secrets ក្នុង Secret Manager និងកំណត់ IAM

**ហាមដាច់ខាត** រក្សាទុក `APP_KEY`, `DB_PASSWORD`, ឬ Telegram Tokens ក្នុង Git។

```bash
# បង្កើត Laravel APP_KEY (base64 32 bytes)
export APP_KEY="base64:$(openssl rand -base64 32)"

printf '%s' "${APP_KEY}" | gcloud secrets create stic-app-key --data-file=- --replication-policy=automatic
printf '%s' "${DB_PASSWORD}" | gcloud secrets create stic-db-password --data-file=- --replication-policy=automatic

# បញ្ចូល Telegram credentials ពិតរបស់អ្នក (ឬទុកតម្លៃទទេបើមិនទាន់ប្រើ)
printf '%s' "YOUR_TELEGRAM_BOT_TOKEN" | gcloud secrets create stic-telegram-bot-token --data-file=- --replication-policy=automatic
printf '%s' "YOUR_TELEGRAM_CHANNEL_ID" | gcloud secrets create stic-telegram-channel-id --data-file=- --replication-policy=automatic
```

បង្កើត Service Account ដាច់ដោយឡែកសម្រាប់ Cloud Run និងផ្តល់សិទ្ធិ៖

```bash
gcloud iam service-accounts create "${RUNTIME_SA_NAME}" \
  --display-name="STIC Info Cloud Run Runtime"

# សិទ្ធិអាន Secrets និងភ្ជាប់ Cloud SQL
for SECRET in stic-app-key stic-db-password stic-telegram-bot-token stic-telegram-channel-id; do
  gcloud secrets add-iam-policy-binding "${SECRET}" \
    --member="serviceAccount:${RUNTIME_SA_EMAIL}" \
    --role="roles/secretmanager.secretAccessor"
done

gcloud projects add-iam-policy-binding "${PROJECT_ID}" \
  --member="serviceAccount:${RUNTIME_SA_EMAIL}" \
  --role="roles/cloudsql.client"

# សិទ្ធិឱ្យ Cloud Run invoke Worker Jobs តាម Cloud Scheduler
gcloud projects add-iam-policy-binding "${PROJECT_ID}" \
  --member="serviceAccount:${RUNTIME_SA_EMAIL}" \
  --role="roles/run.invoker"

# សិទ្ធិសម្រាប់ Cloud Build (សម្រាប់ deploy ស្វ័យប្រវត្តិពេលក្រោយ)
export PROJECT_NUMBER="$(gcloud projects describe "${PROJECT_ID}" --format='value(projectNumber)')"
export CLOUDBUILD_SA="${PROJECT_NUMBER}@cloudbuild.gserviceaccount.com"

gcloud projects add-iam-policy-binding "${PROJECT_ID}" \
  --member="serviceAccount:${CLOUDBUILD_SA}" \
  --role="roles/run.admin"

gcloud iam service-accounts add-iam-policy-binding "${RUNTIME_SA_EMAIL}" \
  --member="serviceAccount:${CLOUDBUILD_SA}" \
  --role="roles/iam.serviceAccountUser"
```

---

## ជំហានទី ៥៖ Build Image, Run Migration, និង Deploy ទៅ Cloud Run

នៅក្នុង Root folder នៃ repository៖

```bash
export IMAGE="${REGION}-docker.pkg.dev/${PROJECT_ID}/${REPO_NAME}/app:latest"
export SQL_CONNECTION="${PROJECT_ID}:${REGION}:${DB_INSTANCE}"

# 5.1 Build & Push Docker Image តាម Cloud Build
gcloud builds submit --tag "${IMAGE}" .

# 5.2 កំណត់ Env Vars រួម
export COMMON_ENV_VARS="APP_NAME=STIC Info,APP_ENV=production,APP_DEBUG=false,APP_TIMEZONE=Asia/Phnom_Penh,APP_LOCALE=km,APP_FALLBACK_LOCALE=en,LOG_CHANNEL=stderr,LOG_LEVEL=warning,DB_CONNECTION=pgsql,DB_HOST=/cloudsql/${SQL_CONNECTION},DB_PORT=5432,DB_DATABASE=${DB_NAME},DB_USERNAME=${DB_USER},DB_SSLMODE=disable,SESSION_DRIVER=database,SESSION_LIFETIME=120,SESSION_ENCRYPT=true,SESSION_SECURE_COOKIE=true,SESSION_SAME_SITE=lax,CACHE_STORE=database,QUEUE_CONNECTION=database,AUDIT_LOG_RETENTION_DAYS=90"
export COMMON_SECRETS="APP_KEY=stic-app-key:latest,DB_PASSWORD=stic-db-password:latest,TELEGRAM_BOT_TOKEN=stic-telegram-bot-token:latest,TELEGRAM_CHANNEL_ID=stic-telegram-channel-id:latest"

# 5.3 បង្កើត និង Run Database Migration Job
gcloud run jobs create stic-info-migrate \
  --image="${IMAGE}" \
  --region="${REGION}" \
  --service-account="${RUNTIME_SA_EMAIL}" \
  --set-cloudsql-instances="${SQL_CONNECTION}" \
  --set-env-vars="${COMMON_ENV_VARS}" \
  --set-secrets="${COMMON_SECRETS}" \
  --args="migrate" \
  --max-retries=1 \
  --task-timeout=300s

gcloud run jobs execute stic-info-migrate --region="${REGION}" --wait

# 5.4 Deploy Cloud Run Web Service
gcloud run deploy "${SERVICE_NAME}" \
  --image="${IMAGE}" \
  --region="${REGION}" \
  --platform=managed \
  --service-account="${RUNTIME_SA_EMAIL}" \
  --add-cloudsql-instances="${SQL_CONNECTION}" \
  --set-env-vars="${COMMON_ENV_VARS}" \
  --set-secrets="${COMMON_SECRETS}" \
  --port=8080 \
  --cpu=1 \
  --memory=512Mi \
  --min-instances=0 \
  --max-instances=5 \
  --concurrency=80 \
  --allow-unauthenticated

# 5.5 ទាញយក URL ផ្លូវការ (*.run.app) ហើយកំណត់ APP_URL
export SERVICE_URL="$(gcloud run services describe "${SERVICE_NAME}" --region="${REGION}" --format='value(status.url)')"
echo "Deployed URL: ${SERVICE_URL}"

gcloud run services update "${SERVICE_NAME}" \
  --region="${REGION}" \
  --update-env-vars="APP_URL=${SERVICE_URL}"
```

> **សម្គាល់៖** ប្រសិនបើអ្នកមិនចង់ឱ្យមាន Cold Start (1–3 វិនាទីពេលគ្មានអ្នកចូលយូរ) អាចប្តូរ `--min-instances=1` (ប៉ុន្តែមានថ្លៃ Instance រត់ជាប់)។

---

## ជំហានទី ៦៖ បង្កើតគណនី Administrator ដំបូងដោយសុវត្ថិភាព

**ហាម** Run Test Seeders លើ Production (`AGENTS.md §4.1`)។ ប្រើ command `php artisan stic:create-admin` តាមរយៈ Cloud SQL Proxy នៅក្នុង Cloud Shell៖

```bash
# ទាញយក Cloud SQL Proxy ក្នុង Cloud Shell (បើមិនទាន់មាន)
curl -fsSL -o cloud-sql-proxy https://storage.googleapis.com/cloud-sql-connectors/cloud-sql-proxy/v2.14.1/cloud-sql-proxy.linux.amd64
chmod +x cloud-sql-proxy

# បើក Proxy នៅ background
./cloud-sql-proxy "${SQL_CONNECTION}" --port=5432 &
PROXY_PID=$!

# អនុញ្ញាតឱ្យ Docker ក្នុង Cloud Shell ទាញ Image ពី Artifact Registry
gcloud auth configure-docker "${REGION}-docker.pkg.dev" --quiet

# រត់ stic:create-admin ដោយផ្ទាល់ (interactive prompt)
docker run -it --rm --network=host \
  -e APP_ENV=production \
  -e APP_KEY="$(gcloud secrets versions access latest --secret=stic-app-key)" \
  -e DB_CONNECTION=pgsql \
  -e DB_HOST=127.0.0.1 \
  -e DB_PORT=5432 \
  -e DB_DATABASE="${DB_NAME}" \
  -e DB_USERNAME="${DB_USER}" \
  -e DB_PASSWORD="$(gcloud secrets versions access latest --secret=stic-db-password)" \
  -e DB_SSLMODE=disable \
  "${IMAGE}" php artisan stic:create-admin

# បិទ Proxy ពេលរួចរាល់
kill "${PROXY_PID}"
```

---

## ជំហានទី ៧៖ កំណត់ Cloud Run Jobs & Cloud Scheduler (Queue & Daily Audit Prune)

ប្រើ Cloud Run Jobs + Cloud Scheduler ដើម្បីរត់ Telegram Queue Worker និងសម្អាត Audit Logs ចាស់លើស 90 ថ្ងៃ៖

```bash
# 7.1 Queue Worker Job (សម្រាប់ SendTelegramNotificationJob)
gcloud run jobs create stic-info-queue \
  --image="${IMAGE}" \
  --region="${REGION}" \
  --service-account="${RUNTIME_SA_EMAIL}" \
  --set-cloudsql-instances="${SQL_CONNECTION}" \
  --set-env-vars="${COMMON_ENV_VARS}" \
  --set-secrets="${COMMON_SECRETS}" \
  --args="queue" \
  --max-retries=1 \
  --task-timeout=180s

# 7.2 Scheduler Job (សម្រាប់ stic:prune-audit-logs តាម routes/console.php)
gcloud run jobs create stic-info-scheduler \
  --image="${IMAGE}" \
  --region="${REGION}" \
  --service-account="${RUNTIME_SA_EMAIL}" \
  --set-cloudsql-instances="${SQL_CONNECTION}" \
  --set-env-vars="${COMMON_ENV_VARS}" \
  --set-secrets="${COMMON_SECRETS}" \
  --args="schedule" \
  --max-retries=1 \
  --task-timeout=300s

# 7.3 កំណត់ Cloud Scheduler triggers
gcloud scheduler jobs create http stic-queue-trigger \
  --location="${REGION}" \
  --schedule="* * * * *" \
  --time-zone="Asia/Phnom_Penh" \
  --uri="https://${REGION}-run.googleapis.com/apis/run.googleapis.com/v1/namespaces/${PROJECT_ID}/jobs/stic-info-queue:run" \
  --http-method=POST \
  --oauth-service-account-email="${RUNTIME_SA_EMAIL}"

gcloud scheduler jobs create http stic-audit-prune-trigger \
  --location="${REGION}" \
  --schedule="0 2 * * *" \
  --time-zone="Asia/Phnom_Penh" \
  --uri="https://${REGION}-run.googleapis.com/apis/run.googleapis.com/v1/namespaces/${PROJECT_ID}/jobs/stic-info-scheduler:run" \
  --http-method=POST \
  --oauth-service-account-email="${RUNTIME_SA_EMAIL}"
```

---

## ជំហានទី ៨៖ ការ Backup មុនពេល Migration និងការ Deploy លើកក្រោយ (CI/CD)

### 8.1 Pre-Migration Backup (កាតព្វកិច្ចតាម `AGENTS.md §3.1`)

បង្កើត Cloud Storage Bucket ខាងក្រៅ Git Repository សម្រាប់រក្សាទុក Backup៖

```bash
export BACKUP_BUCKET="gs://${PROJECT_ID}-stic-backups"
gcloud storage buckets create "${BACKUP_BUCKET}" --location="${REGION}" --uniform-bucket-level-access

# Export SQL Backup មុនពេលរត់ Migration ធំៗ
gcloud sql export sql "${DB_INSTANCE}" \
  "${BACKUP_BUCKET}/pre_migration_$(date +%Y%m%d_%H%M%S).sql.gz" \
  --database="${DB_NAME}"
```

### 8.2 Deploy កំណែថ្មី (New Releases)

រាល់ពេលមានកូដថ្មី គ្រាន់តែ run `cloudbuild.yaml` (វានឹង Build Image -> Run `stic-info-migrate` -> Update Worker Jobs -> Deploy `stic-info-web`)៖

```bash
gcloud builds submit --config=cloudbuild.yaml .
```

### 8.3 ការភ្ជាប់ Custom Domain នាពេលអនាគត (Optional)

```bash
gcloud beta run domain-mappings create \
  --service="${SERVICE_NAME}" \
  --domain="info.stic.edu.kh" \
  --region="${REGION}"
```

បន្ទាប់មកបន្ថែម DNS records ដែល Google ផ្តល់ជូន ហើយកែ `APP_URL=https://info.stic.edu.kh` លើ Cloud Run Service និង Jobs។

---

## ជំហានទី ៩៖ បញ្ជីត្រួតពិនិត្យក្រោយពេល Deploy (Post-Deployment Checklist)

1. **Health Check:** បើក `${SERVICE_URL}/up` (ត្រូវត្រឡប់ HTTP 200) និង `${SERVICE_URL}/api/v1/health` (ត្រូវត្រឡប់ JSON `{"status":"healthy"}`)។
2. **HTTPS & Security Headers:** ពិនិត្យ Header តាម `curl -I "${SERVICE_URL}"`៖
   - `Strict-Transport-Security`
   - `X-Frame-Options: SAMEORIGIN`
   - `X-Content-Type-Options: nosniff`
   - `Content-Security-Policy`
3. **Authentication & Admin Login:** ចូលប្រើដោយគណនី Admin ដែលបានបង្កើតក្នុងជំហានទី ៦ ហើយសាកល្បងចុះឈ្មោះគ្រូ/សិស្ស។
4. **PostgreSQL GiST Timetable Check:** បង្កើតកាលវិភាគជាប់គ្នា (ឧ. `08:00–10:00` និង `10:00–12:00` ថ្ងៃដូចគ្នា គ្រូដូចគ្នា) ត្រូវតែអនុញ្ញាត ចំណែកម៉ោងជាន់គ្នា (ឧ. `09:00–11:00`) ត្រូវតែបដិសេធ។
5. **Audit Logs Immutability:** ផ្ទៀងផ្ទាត់ថា `audit_logs` កត់ត្រា Action និងមិនអាច `UPDATE` បាន។
6. **Responsive Mobile Check:** បើក URL លើទូរសព្ទ ឬ Chrome DevTools (`375px`) ដើម្បីបញ្ជាក់ថាគ្មាន Horizontal Overflow។
