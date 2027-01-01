<div align="center">
<img src="public/favicon.svg" width="120" alt="FamilyOS"/>

# FamilyOS
### Get things done together as a family

[![Website](https://img.shields.io/badge/Website-familyos.einsle.app-4a2343)](https://familyos.einsle.app)
[![Wiki](https://img.shields.io/badge/Docs-Wiki-6e5468)](https://github.com/roberteinsle/FamilyOS/wiki)
[![Release](https://img.shields.io/github/v/release/roberteinsle/FamilyOS?label=Version)](https://github.com/roberteinsle/FamilyOS/releases)
[![Tests](https://img.shields.io/github/actions/workflow/status/roberteinsle/FamilyOS/build.yml?branch=main&label=Tests)](https://github.com/roberteinsle/FamilyOS/actions/workflows/build.yml)
[![License](https://img.shields.io/badge/License-AGPL--3.0-blue)](LICENSE)

<img src="public/images/social-preview.png" width="720" alt="FamilyOS: get things done together as a family. A task list of Family Mustermann and a push notification: Max finished “Take out the bins”."/>

</div>

---

FamilyOS is a small, open source app for families. Share tasks, assign them to one or more members, tick them off and know when something is done: whoever created a task gets a push notification as soon as someone else finishes it. It runs as an installable web app on every phone and computer, including iPhone, and keeps working without signal. The app is built from modules; tasks, a recipe collection and a shared shopping list are here, a weekly meal plan is next. The interface speaks English, German, French and Spanish.

## Installation & quick start

**Hosted:** [familyos.einsle.app](https://familyos.einsle.app) runs the latest version for families, free and without setup.

**Self-hosted:** FamilyOS ships as one Docker image for `linux/amd64` and `linux/arm64` (`ghcr.io/roberteinsle/familyos`) and needs a domain with HTTPS and an SMTP account for the sign-in links. A small server, a NAS or a Raspberry Pi (64-bit) is enough; PostgreSQL comes with the compose file, no Redis is needed.

The **[self-hosting guide in the wiki](https://github.com/roberteinsle/FamilyOS/wiki/Self-hosting)** walks you through it:

1. Save [`deploy/docker-compose.selfhost.yml`](deploy/docker-compose.selfhost.yml) as `compose.yaml` and [`deploy/selfhost.env.example`](deploy/selfhost.env.example) as `.env`.
2. Fill in `.env`, at least `APP_KEY`, `APP_URL`, `ADMIN_EMAIL`, `DB_PASSWORD` and `MAIL_*` ([Configuration](https://github.com/roberteinsle/FamilyOS/wiki/Self-hosting#configuration)).
3. `docker compose up -d` and point your reverse proxy at `127.0.0.1:8080`.
4. Sign in with a link sent to `ADMIN_EMAIL`, add a passkey and work through the setup check in the admin area.

Updates are a new image tag; the database is migrated automatically on start. Make a backup first ([Backups](https://github.com/roberteinsle/FamilyOS/wiki/Self-hosting#backups)).

## How it works

You create your family and become its first parent. Parents add members and invite them by email; children and small kids without a phone are members too. Every member can create tasks and tick them off, and the home page shows what is next.

- **Made for the phone:** bottom tab bar, one big "+" button, install it to the home screen like an app.
- **Works offline:** ticking off, creating and changing tasks wait on the device and sync when the connection is back.
- **Private by design:** no ads, no tracking, no external fonts, no passwords. Sign in with a passkey or an email link.

## Features

| Area | What it does |
|---|---|
| [Tasks](https://github.com/roberteinsle/FamilyOS/wiki/Tasks) | Due date, several assignees or "for everyone", notes with links, photos, subtasks, pinning; search, filter by member and sort |
| [Recipes](https://github.com/roberteinsle/FamilyOS/wiki/Recipes) | The family's recipe collection: photo, ingredients, steps, categories and tags, search by ingredient, star ratings, print, import from a link, photo or text (AI only with the family's own key) |
| [Shopping](https://github.com/roberteinsle/FamilyOS/wiki/Shopping) | One shared list filled by tapping: suggests what is due again, remembers the shop, sorted by shop and product group, takes ingredients from recipes, works offline |
| [Push notifications](https://github.com/roberteinsle/FamilyOS/wiki/Tasks#notifications) | The creator hears when a task is done, assignees when they get one; optionally by email through the family's own mail account |
| [Offline & install](https://github.com/roberteinsle/FamilyOS/wiki/Tasks#offline) | Installable web app (PWA); changes queue on the device and sync later |
| [Family](https://github.com/roberteinsle/FamilyOS/wiki/Family) | Parents and children, members without an account, invitations by email |
| [Your data](https://github.com/roberteinsle/FamilyOS/wiki/Family#your-data-export-and-deletion) | Export everything as JSON, delete your account or the whole family |
| [Sign-in](https://github.com/roberteinsle/FamilyOS/wiki/Sign-in) | Passkeys and one time email links, no passwords; admin area only with a passkey |
| [Modules](https://github.com/roberteinsle/FamilyOS/wiki/Modules) | Tasks, recipes and shopping today; a meal plan is planned |
| [API](https://github.com/roberteinsle/FamilyOS/wiki/API) | Every flow of the web app as a JSON API, ready for native apps |
| [For operators](https://github.com/roberteinsle/FamilyOS/wiki/Operations) | Legal pages from a form in every language, SEO settings, setup check, limits per family |

Everything else, every screen and every setting, is in the **[wiki](https://github.com/roberteinsle/FamilyOS/wiki)**.

## Privacy & security

FamilyOS stores your family's data only on the server of the instance you use, in its own PostgreSQL database. There is no telemetry, no advertising and no external resources; push notifications go only to the push services of the browsers. Photos are stripped of location and camera data. Families can export or delete their data at any time.

Every change runs through the tests (PostgreSQL), code style checks, static analysis, a dependency audit, a secret scan and an image scan before an image is published. Please do not report vulnerabilities in a public issue; use [private vulnerability reporting](https://github.com/roberteinsle/FamilyOS/security/advisories/new) instead.

## Contributing

Ideas, wishes and bug reports are welcome as an [issue](https://github.com/roberteinsle/FamilyOS/issues/new). New modules start with an issue that describes how a real family would use them.

**For developers:** PHP 8.5, Laravel 13, Filament 5, Blade and Tailwind CSS 4, PostgreSQL 18, Sanctum, tests with Pest. The repository opens ready to use in a dev container or GitHub Codespaces:

```sh
cp .env.example .env              # set ADMIN_EMAIL or REGISTRATION_MODE=open
php artisan key:generate
php artisan migrate
php artisan serve                 # and in a second terminal: npm run dev
vendor/bin/pest                   # tests (PostgreSQL, database app_test)
```

The sign-in link for local use is written to `storage/logs/laravel.log`. Architecture notes and project rules are in [CLAUDE.md](CLAUDE.md); the full description of every feature is in the [handbook](handbuch), from which the wiki is generated.

## Links

- **Website:** [familyos.einsle.app](https://familyos.einsle.app)
- **Wiki:** [Documentation and self-hosting guide](https://github.com/roberteinsle/FamilyOS/wiki)
- **Versions:** [Releases](https://github.com/roberteinsle/FamilyOS/releases)

## License

FamilyOS is free software under the [GNU Affero General Public License v3.0](LICENSE). You may use, adapt and share it at no cost. If you offer a modified version to others over a network, you must publish its source code under the AGPL-3.0 as well.
