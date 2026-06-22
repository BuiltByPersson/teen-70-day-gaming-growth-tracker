# Security

This project is designed as a small family/self-hosted tracker, not a multi-tenant SaaS product.

## Do Not Publish Private Data

Never commit or share:

- `api/v1/config.php`
- `storage/gaming_growth70.sqlite`
- SQLite WAL/SHM/journal files
- JSON or CSV exports with real family data
- screenshots that include a real name, Riot ID, notes, or private schedule

## First Install

The first-install parent password is:

```txt
changeme
```

Change it immediately in `parent.php`.

## Current Protections

- Parent login is server-side.
- Parent password is stored as a PHP password hash.
- Parent-only endpoints require a parent session.
- SQL statements use PDO prepared statements.
- Public state does not expose the parent password hash.
- JSON export excludes the parent password hash.
- `storage/.htaccess` blocks direct web access to SQLite files on Apache-compatible hosting.
- Optional API keys live in `api/v1/config.php`, which is ignored by git.

## Known Limits

- Parent POST actions do not currently use CSRF tokens.
- The optional match sync endpoint is public if enabled, though daily syncs are capped.
- This app assumes a trusted family/self-hosted environment.
- SQLite storage needs filesystem write access and regular backups.

## Recommended Hardening Before Serious Public Use

- Add CSRF tokens to parent POST actions.
- Put the app behind HTTPS.
- Use a strong parent password.
- Restrict access by HTTP auth or IP allowlist if hosting for one family.
- Keep PHP and the hosting environment patched.
- Back up `storage/gaming_growth70.sqlite`.

## Reporting Issues

If this is published on GitHub, use private security advisories for sensitive reports and normal issues for non-sensitive bugs.
