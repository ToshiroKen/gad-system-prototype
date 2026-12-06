# Docker CLI Verification & Troubleshooting Guide

Run these commands from inside `output_folder/legazpi_gad_system/` on your test server to validate the **Nginx proxy (`proxy`)**, **PHP 8.3-Apache (`web`)**, and **MySQL 8.0 (`db`)** stack.

---

## 1. Pre-Flight & Compose Validation
```bash
cd output_folder/legazpi_gad_system

# Optional: customize ports or passwords
cp .env.example .env

# Validate docker-compose.yml syntax and merged config
docker compose config

# Check if ports 8080 or 3306 are already in use on the host
ss -tulpn | grep -E ':(8080|3306)\b' || true
```
- If port `8080` or `3306` is occupied, change `HTTP_PORT` / `MYSQL_PORT` in `.env` (e.g., `HTTP_PORT=8085`).

---

## 2. Build & Start Containers
```bash
# Build images and start all services in detached mode
docker compose up -d --build

# Watch container status until both db and proxy report (healthy)
docker compose ps
```
Expected `docker compose ps` status:
- `legazpi_gad_mysql` -> `Up ... (healthy)`
- `legazpi_gad_web` -> `Up ...`
- `legazpi_gad_proxy` -> `Up ... (healthy)`

---

## 3. Inspect Logs (Check for Boot / SQL Init Errors)
```bash
# Tail logs for all services
docker compose logs --tail=80

# Or inspect each container individually
docker compose logs db --tail=60
docker compose logs web --tail=60
docker compose logs proxy --tail=60
```
**What to look for in `db` logs:**
- `ready for connections` and no `ERROR 1064` or `ERROR 1045` during `01_schema.sql` / `02_seed.sql`.
- *Note:* MySQL only runs `/docker-entrypoint-initdb.d/*.sql` on a **brand-new empty volume**. If you tested an earlier failed schema and want a clean re-seed, run:
  ```bash
  docker compose down -v
  docker compose up -d --build
  ```

---

## 4. Verify MySQL Schema & Seed Data
```bash
# Check tables and row counts inside MySQL
docker compose exec db mysql -u root -pLegazpiRoot@2026 -e "
USE legazpi_gad_db;
SHOW TABLES;
SELECT
  (SELECT COUNT(*) FROM users) AS users_cnt,
  (SELECT COUNT(*) FROM barangays) AS barangays_cnt,
  (SELECT COUNT(*) FROM departments) AS departments_cnt,
  (SELECT COUNT(*) FROM gad_categories) AS categories_cnt,
  (SELECT COUNT(*) FROM gad_subcategories) AS subcats_cnt,
  (SELECT COUNT(*) FROM gad_records) AS gad_records_cnt,
  (SELECT COUNT(*) FROM drrm_events) AS drrm_events_cnt,
  (SELECT COUNT(*) FROM drrm_records) AS drrm_records_cnt,
  (SELECT COUNT(*) FROM internal_office_records) AS io_records_cnt;
"
```
Expected baseline counts:
- `users_cnt = 3` (`admin`, `staff`, `viewer`)
- `barangays_cnt = 40`
- `departments_cnt = 25`
- `categories_cnt = 10` (`01A`..`09`)
- `gad_records_cnt > 0`, `drrm_events_cnt = 2`, `io_records_cnt = 25`

---

## 5. Verify PHP-to-MySQL, Nginx Proxy & Cloudflare Tunnel Readiness
```bash
# 1. Verify Nginx configuration syntax inside the proxy container
docker compose exec proxy nginx -t

# 2. Verify Nginx health endpoint
curl -i http://localhost:8080/healthz

# 3. Verify PHP container reaches MySQL via PDO
docker compose exec web php -r '
require "/var/www/html/config/database.php";
$pdo = get_db();
echo "PDO OK: " . $pdo->query("SELECT COUNT(*) FROM barangays")->fetchColumn() . " barangays\n";
'

# 4. Verify web login page through Nginx proxy
curl -I http://localhost:8080/index.php

# 5. Verify unauthenticated API auth endpoint returns JSON + CSRF token
curl -s http://localhost:8080/api/auth.php

# 6. Simulate Cloudflare Tunnel forwarding X-Forwarded-Proto: https
curl -i -H "X-Forwarded-Proto: https" http://localhost:8080/api/auth.php
```
Expected results:
- `nginx -t` reports `syntax is ok` and `test is successful`.
- `/healthz` returns `HTTP/1.1 200 OK` with `ok`.
- `PDO OK: 40 barangays`.
- `/api/auth.php` returns `{"ok":true,"authenticated":false,"user":null,"csrf_token":"..."}` and when `X-Forwarded-Proto: https` is present, the `Set-Cookie` header includes `Secure; HttpOnly; SameSite=Lax`.

---

## 6. Test End-to-End Login, Upload & Handover Cleanup via CLI (`curl`)
```bash
# 1. Grab CSRF token and session cookie
CSRF=$(curl -s -c /tmp/gad_cookies.txt http://localhost:8080/api/auth.php | php -r '$d=json_decode(stream_get_contents(STDIN),true); echo $d["csrf_token"];')

# 2. Log in as admin
curl -s -b /tmp/gad_cookies.txt -c /tmp/gad_cookies.txt \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: $CSRF" \
  -d '{"action":"login","username":"admin","password":"LegazpiGAD@2026"}' \
  http://localhost:8080/api/auth.php

# 3. Verify Dashboard API responds with aggregated totals
curl -s -b /tmp/gad_cookies.txt "http://localhost:8080/api/dashboard.php?year=2026" | head -c 400; echo ""

# 4. Verify storage permissions inside web container
docker compose exec web ls -ld /var/www/html/storage /var/www/html/storage/uploads /var/www/html/storage/backups
```

---

## 7. Switching Nginx to Direct HTTPS (When Leaving Cloudflare Tunnel)
1. Place `server.crt` and `server.key` in `nginx/certs/`.
2. In `nginx/default.conf`, uncomment the `server { listen 443 ssl; ... }` placeholder block.
3. In `docker-compose.yml`, uncomment `"${HTTPS_PORT:-8443}:443"` and `./nginx/certs:/etc/nginx/certs:ro`.
4. Reload Nginx:
   ```bash
   docker compose up -d proxy
   docker compose exec proxy nginx -t && docker compose exec proxy nginx -s reload
   ```

---

## 8. Diagnostic Bundle (If You Hit Errors on the Test Server)
Run this single command and paste the output back so we can diagnose any issue quickly:
```bash
{
  echo "=== DOCKER PS ==="; docker compose ps;
  echo "=== PROXY LOGS ==="; docker compose logs proxy --tail=30;
  echo "=== WEB LOGS ==="; docker compose logs web --tail=30;
  echo "=== DB LOGS ==="; docker compose logs db --tail=30;
} 2>&1
```
