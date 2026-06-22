# Teen 70-Day Gaming Growth Tracker

A small self-hosted PHP/SQLite tracker for families who want to run a structured 70-day summer gaming improvement project with a teenager.

The app tracks daily habits, practice tasks, sleep, exercise, review behavior, parent approval, late recovery, CSV/JSON exports, and optional Valorant match evidence sync.

It is meant as inspiration and a practical base, not a promise of esports success.

## What It Measures

- Daily mission completion
- Manual daily check-ins
- Sleep, exercise, focus, tilt, and review habits
- Weekly focus goals
- A 70-day phase journey
- Parent notes and approvals
- Late recovery with a visible discipline signal
- Optional match evidence through HenrikDev/Riot identity settings

The tracker does not calculate a "pro probability" or "pro readiness" score.

## Stack

- PHP 8.2 compatible code
- SQLite with WAL mode
- PDO
- Vanilla JavaScript
- Plain CSS
- No Composer
- No npm
- No framework
- Works on many shared hosts and cPanel-style accounts

## Quick Local Start

From the project folder:

```bash
php -S localhost:8000
```

Open:

```txt
http://localhost:8000
```

Then open the parent dashboard:

```txt
http://localhost:8000/parent.php
```

Default first-install parent password:

```txt
changeme
```

Change it immediately from the parent dashboard.

## Shared Hosting Install

1. Upload the project files to your public web folder or a subfolder such as `gaming70/`.
2. Keep `storage/.htaccess` in place.
3. Visit `index.php` once. The app creates `storage/gaming_growth70.sqlite` automatically.
4. Open `parent.php`.
5. Log in with `changeme`.
6. Change the parent password.
7. Set the project start date and current day mode.

Do not upload or publish any existing `storage/*.sqlite` file unless you intentionally want to share that data.

## Optional Valorant Match Sync

Manual tracking works without any API key.

To enable the optional HenrikDev/Valorant sync:

1. Copy `api/v1/config.example.php` to `api/v1/config.php`.
2. Add your own HenrikDev API key and Riot identity.
3. Keep `api/v1/config.php` private.

`api/v1/config.php` is ignored by git.

## Publishing This Project

GitHub is the best public home for the code.

Use GitHub for:

- source code
- README instructions
- issues and improvements
- downloadable releases

Do not use GitHub Pages for the live app. GitHub Pages cannot run PHP or SQLite. For a live demo, use normal PHP hosting, cPanel hosting, Oderland, or another host that supports PHP and writable SQLite storage.

## Safety Notes

- Do not commit `api/v1/config.php`.
- Do not commit `storage/gaming_growth70.sqlite`.
- Do not publish a real teenager's name, Riot ID, notes, exported JSON, CSV, or database.
- Change the default parent password immediately.
- Treat this as a family/self-hosted tool, not a hardened public SaaS product.

See `SECURITY.md` for more detail.
