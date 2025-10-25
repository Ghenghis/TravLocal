# TravianZ1 – Enterprise Blueprint (2025)

This document is the **single source of truth** for running, testing, securing, operating, and releasing TravianZ1 in 2025. It assumes PHP **8.3**, MariaDB **11**, Docker, and GitHub.

---

## 1) Architecture & Environments

### Runtime
- **App**: PHP 8.3 + Apache (Docker)
- **DB**: MariaDB 11 (Docker)
- **Admin DB**: phpMyAdmin (optional, Docker)

### Environments
- **Development**: `PHP_MODE=development`, CSP report-only, verbose logs
- **Production**: `PHP_MODE=production`, CSP enforced, secure cookies, error pages (no stack traces)

### Ports (default, override in `.env`)
- App: `APP_PORT=8080` → http://localhost:8080
- phpMyAdmin: `8081` → http://localhost:8081

### Secrets & Config
- All config via `.env`. Copy from `.env.example` and set values:
  - `BASE_URL`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_ROOT_PASS`, `TABLE_PREFIX`, `COOKIE_SALT`

---

## 2) Getting Started

```bash
# 1) Install dependencies
composer install

# 2) Configure
cp .env.example .env
# edit .env values as needed

# 3) Run (development)
docker compose up -d --build

# 4) Run (production tuning + enforced CSP)
docker compose build --build-arg PHP_MODE=production --build-arg CSP_MODE=enforced
docker compose up -d
```

- App: http://localhost:8080  
- phpMyAdmin: http://localhost:8081 (host `db` inside compose)

---

## 3) Security Posture (2025)

### HTTP headers (via Apache conf)
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: no-referrer-when-downgrade`
- `X-XSS-Protection: 1; mode=block` *(kept for legacy UAs)*
- **CSP**:
  - **Report-only** by default for local/dev.
  - **Enforced profile** available; enable with `--build-arg CSP_MODE=enforced`.

### PHP runtime (production)
- `display_errors=Off`, `log_errors=On`
- `session.cookie_secure=On`, `session.cookie_httponly=On`, `session.cookie_samesite=Lax`
- OPcache enabled

### Codebase constraints
- **No** `mysql_*`, **no** `eval/assert`, **no** `/e` regex modifier, **no** `each()`
- Prefer parameterized queries (mysqli / PDO), centralized escaping helpers

### Secrets
- Never commit `.env`
- Use environment-scoped secrets in CI (`secrets.*`) and GitHub environments (staging/production)

---

## 4) Testing Strategy

### Test Types
- **Policy tests** (ban dangerous PHP patterns; ensure `.env.example` keys)
- **Parser tests** (every PHP file tokenizes successfully)
- **Feature/E2E tests** (real HTTP flows with cookies/CSRF)
- **Non-functional** (optional): load smoke via k6, a11y smoke via axe-core

### Running tests
```bash
# Unit / policy / parser
composer install
./vendor/bin/phpunit

# Feature (E2E) once stack is up
./vendor/bin/phpunit --testsuite Feature
```

### E2E Flow Matrix (implement assertions per flow)
1. **Installer** → writes config, creates schema, redirects home
2. **Auth** → register → login → session cookie; `users` and `vdata` rows exist
3. **Resources** → upgrade field; production increases
4. **Building** → queue; tick; level++ visible
5. **Market** → A posts offer; B accepts; resource deltas visible
6. **Messages** → A→B; B sees subject/body
7. **Alliance** → create → invite → accept; members list reflects both
8. **Troops/Battle** → train → send raid → battle report generated
9. **Reports** → latest report opens; summary strings parsed
10. **Map/Profile** → map loads; tile → profile link OK
11. **Admin/Cron** → automation endpoints return 200; no notices

> **Note**: Use the provided `tests/_helpers/HttpClient.php` for cookie handling and token extraction.

---

## 5) CI/CD (GitHub)

### Required checks
- **PHPCS** (PSR-12), **PHPStan** (lvl 4), **PHPUnit** (all suites)
- **CodeQL** weekly
- **Dependabot** weekly (Composer, Docker, Actions)

### Workflows
- `.github/workflows/ci.yml`
  - Matrix: PHP 8.3 & 8.2
  - MariaDB 11 service
  - Unit/policy tests
  - Bring up Docker → **Feature (E2E)** tests
  - Build Docker image (prod mode) as a separate job

### Releases
- **Release Drafter** creates draft notes on merges
- Tag semver releases: `vYYYY.MM.PATCH` (e.g., `v2025.10.25`)

---

## 6) Namespaces & Autoload (PSR-4)

### Goal
Modernize `GameEngine/*` to PSR-4 with Composer autoload and remove fragile `require` chains.

### Steps
1. Dry-run helper:
   ```bash
   php tools/psr4_namespace_helper.php
   cat Migration_Reports/psr4_namespace_report.json
   ```
2. Branch + write:
   ```bash
   git checkout -b feature/psr4
   php tools/psr4_namespace_helper.php --write
   composer dump-autoload -o
   ```
3. Replace `require` chains with autoloaded classes as you touch each module.
4. Keep CI green (PHPCS, PHPStan, PHPUnit).

---

## 7) Observability & Ops

### Logging
- JSON logs to stdout (Docker captures). Include a correlation id per request.
- Error pages (40x/50x) must not leak stack traces; log the details with correlation id instead.

### Backups
- **DB export**: `mysqldump -h db -u root -p${DB_ROOT_PASS} ${DB_NAME} > backup.sql`
- **DB import**: `mysql -h db -u root -p${DB_ROOT_PASS} ${DB_NAME} < backup.sql`
- Document volume strategy for persistent data.

### Runbooks
- **Install**: `.env` → `docker compose up -d`
- **Upgrade**: pull new image, run DB migrations (if any), roll forward
- **Rollback**: redeploy previous tag, restore DB backup if needed
- **Reset admin password**: documented SQL or UI path
- **Seed world data**: optional `initdb/02-e2e.sql` for CI speed

---

## 8) Performance

- Enable **OPcache** in production php.ini
- Avoid N+1 queries; prefer batched reads
- Cache static templates/fragments if needed
- Add lightweight k6 smoke (10 VUs/1–2 min) to check p95 and error rates

---

## 9) Accessibility & i18n (essentials)

- Ensure form labels and button roles are present for:
  - Install, Login/Register, Village overview, Market, Messaging
- Contrast checks on key screens
- Externalize strings gradually; maintain language files

---

## 10) Security Checklist (ship criteria)

- [ ] CSP **enforced** (after verifying assets)
- [ ] Cookies: `Secure`, `HttpOnly`, `SameSite=Lax` (prod)
- [ ] No `eval/assert`, `mysql_*`, `/e` modifier, or `each()` in codebase
- [ ] CodeQL clean (no open alerts)
- [ ] Secrets never committed; `.env` in gitignore
- [ ] Input validation and escaping used consistently (messages, alliance, reports)

---

## 11) GA Exit Criteria

- All CI jobs green on PHP 8.3/8.2
- **Feature/E2E** suites pass with real assertions (not placeholders)
- CSP enforced build runs without violations
- Release notes drafted by Release Drafter; tag pushed
- Runbooks verified (install + backup/restore)

---

## 12) Known Gaps & Decisions

- **E2E assertions** must be completed against live pages (installer, gameplay flows).
- **PSR-4**: helper + plan included; apply incrementally.
- **CSP enforced**: available; verify and enable by default post-asset review.
- **Load/a11y smoke**: optional but recommended.

---

## 13) Make Targets

```make
up:        # start Docker stack (builds if needed)
down:      # stop & remove volumes
rebuild:   # rebuild images without cache
logs:      # tail compose logs
reset-db:  # nuke volumes, rebuild fresh
test:      # unit + policy + parser tests
e2e:       # start stack + run Feature tests
```

---

## 14) FAQ

**Q: Should I use installer or SQL seed in CI?**  
A: For speed and determinism in CI, prefer **SQL seed** (initdb/02-e2e.sql). For parity, maintain an installer regression Flow as well.

**Q: Why not enforce CSP by default?**  
A: It can break inline assets. Verify first, then flip with `--build-arg CSP_MODE=enforced` in production builds.

**Q: Can I push directly to `main`?**  
A: Protect `main`. Require Actions checks + CodeQL. Use PRs with reviewers (@Ghenghis as CODEOWNER).

---

## 15) Quick Commands

```bash
# development
cp .env.example .env
docker compose up -d --build

# tests
composer install
./vendor/bin/phpunit
./vendor/bin/phpunit --testsuite Feature

# production build
docker compose build --build-arg PHP_MODE=production --build-arg CSP_MODE=enforced
docker compose up -d
```

---

**License**: GPL-3.0 (inherited from original repository).  
**Maintainer**: @Ghenghis  
**Support**: open Issues / Discussions on GitHub.
