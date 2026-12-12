# FamilyOS

A small, offline-capable app for families, built from modules. The first module is tasks: create your family, add members, assign tasks, tick them off – and whoever created a task gets a push notification when it is done. A shopping list and recipes with meal planning are planned as further modules. Works as an installable web app (PWA) on phones, including iOS.

Languages: English, German, French, Spanish.

## Use it

- **Hosted:** use an instance someone runs for families (free, no setup).
- **Self-hosted:** run your own with Docker on a server, NAS or Raspberry Pi (amd64/arm64): `deploy/docker-compose.selfhost.yml` and the [Self-hosting](handbuch/Self-hosting.md) page.

## Development quick start

1. Open a Codespace (Code → Codespaces → Create codespace on main).
2. `cp .env.example .env && php artisan key:generate && php artisan migrate`
3. `php artisan serve` and, in a second terminal, `npm run dev`

Sign-in links end up in `storage/logs/laravel.log` locally (`MAIL_MAILER=log`). Set `ADMIN_EMAIL` or `REGISTRATION_OPEN=true` to create the first account.

Details are in the manual (`handbuch/`, source of the wiki).

## Stack

Laravel 13, Filament 5 (admin under `/verwaltung`, passkey required), PostgreSQL 18, Blade + Tailwind 4, Sanctum (JSON API for the PWA and future native apps), passkeys and magic links (no passwords).

## Operations

GitHub Actions tests the code, builds the image and pushes it to GHCR; Coolify only pulls it (`deploy/docker-compose.coolify.yml`). PostgreSQL is a separate Coolify resource.

## License

AGPL-3.0
