# Lazydog Handover

This is the shortest path for a parent or teenager who wants to run the tracker.

## What You Get

Teen 70-Day Gaming Growth Tracker is a self-hosted summer project app. It helps a family track whether gaming practice is disciplined, healthy, reviewed, and consistent.

It does not predict professional success.

## Local Test

1. Install PHP 8.2 or newer.
2. Open a terminal in this folder.
3. Run:

```bash
php -S localhost:8000
```

4. Open:

```txt
http://localhost:8000
```

5. Open parent dashboard:

```txt
http://localhost:8000/parent.php
```

6. Log in with:

```txt
changeme
```

7. Change the password immediately.

## Live Server Upload

1. Create a folder on your hosting account, for example `gaming70`.
2. Upload all project files and folders.
3. Make sure this file exists on the server:

```txt
storage/.htaccess
```

4. Visit:

```txt
https://your-domain.example/gaming70/
```

5. The app creates the SQLite database automatically.
6. Go to:

```txt
https://your-domain.example/gaming70/parent.php
```

7. Log in with `changeme`.
8. Change the password.
9. Set start date, timezone, and current day mode.

## Optional Match Sync

The app works without match sync.

If you want optional Valorant match sync:

1. Copy:

```txt
api/v1/config.example.php
```

2. Rename the copy to:

```txt
api/v1/config.php
```

3. Add your own HenrikDev API key and Riot identity.
4. Never upload `config.php` to GitHub.

## Files You Must Not Share

Never publish these:

```txt
api/v1/config.php
storage/gaming_growth70.sqlite
storage/gaming_growth70.sqlite-wal
storage/gaming_growth70.sqlite-shm
storage/gaming_growth70.sqlite-journal
exports with real family data
screenshots with real player identity
```

## Backup

The important live data is here:

```txt
storage/gaming_growth70.sqlite
```

Back it up before server moves, resets, or big updates.

## Safe Customization

Good things to customize:

- player name
- game title
- daily tasks
- weekly goals
- family time limit
- screen cutoff
- project start date
- phase names
- styling colors

Be careful changing:

- API endpoints
- database migrations
- parent login
- storage protection
- export code

## Before Sharing Your Version

Run a personal-data check:

```bash
rg "real-name|riot-tag|domain|api-key|password|token|secret"
```

Also inspect:

```txt
api/v1/config.php
storage/
screenshots
exports
```
