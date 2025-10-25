# TravianZ → 2025 Enterprise Migration Kit

This kit contains:
- Dockerized PHP 8.3 + MariaDB 11 stack
- Composer + Dotenv bootstrap
- Static analysis (PHP_CodeSniffer, PHPStan) configs
- Automated mechanical fixes for legacy patterns
- A per-file compatibility report under `Migration_Reports/php_compat_report.csv`

## Quick Start

```bash
docker compose up -d --build
# Visit http://localhost:8080
```

To seed DB, place SQL dumps into `initdb/` (some provided by the repo).

## Notes
- Some complex legacy patterns are flagged with TODO comments (e.g. `each()`, `preg_replace /e`, `create_function`). Review and convert to foreach/closures/preg_replace_callback respectively.
- Environment variables live in `.env` (copy from `.env.example`).

## Reports
See `Migration_Reports/` for auto-detected issues and applied fixes per file.
