# Operations

FamilyOS follows the shared deployment standard: GitHub Actions builds the image and pushes it to `ghcr.io/<owner>/<repo>` (lower case, e.g. `ghcr.io/<owner>/familyos`); Coolify starts `deploy/docker-compose.coolify.yml` and only pulls. PostgreSQL is a separate Coolify resource. Migrations run on container start.

Running your own instance outside Coolify: see [Self-hosting](Self-hosting).

## Environment variables

| Variable | Purpose |
|---|---|
| `APP_URL` | Public URL, e.g. `https://familyos.example.com`. Links in mails and the passkey domain come from here. |
| `APP_NAME` | Name shown in the app, mails and notifications (default `FamilyOS`). The session cookie name derives from it, so changing it signs everyone out once. |
| `APP_KEY` | Never change in production. |
| `ADMIN_EMAIL` | First admin account. |
| `ADMIN_PATH` | Path of the admin area, default `verwaltung`. `/admin` redirects there. |
| `REGISTRATION_OPEN` | `true`: anyone can create an account. `false`: only `ADMIN_EMAIL` and invited people. |
| `SOURCE_URL` | Optional `https://` link to the source code, shown on the landing page (AGPL-3.0). Empty: no link. |
| `INSTANCE_OPERATOR`, `INSTANCE_CONTACT_EMAIL` | Optional: who runs this instance. Shown to apps through `GET /api/instance`. |
| `INSTANCE_IMPRINT_URL`, `INSTANCE_PRIVACY_URL`, `INSTANCE_TERMS_URL` | Optional `https://` links to legal pages hosted elsewhere. They win over pages written in the admin area. |
| `INSTANCE_NOTICE` | Optional banner text on every page, e.g. planned maintenance. Empty: no banner. |
| `FAMILY_MAX_MEMBERS`, `FAMILY_MAX_OPEN_TASKS` | Limits per family against abuse (default 12 members, 500 open tasks; `0` = no limit). Checked in the services; the app shows a translated message. |
| `TRUST_CLOUDFLARE` | `true` only when the server is reachable through Cloudflare alone (uses `CF-Connecting-IP`). |
| `DB_*` | PostgreSQL resource in Coolify. |
| `MAIL_*` | SMTP for sign-in and invitation mails, e.g. Amazon SES over SMTP (see [Self-hosting](Self-hosting#mail)). Credentials only in the environment. |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Web Push key pair. Generate once with `php artisan push:vapid-keys` and never change it (every browser would have to turn notifications on again). Without keys the app works without push. |
| `VAPID_SUBJECT` | Contact for the push services, `mailto:` address or `https://` URL. Defaults to `APP_URL`. |

The admin area (`/verwaltung`, or `ADMIN_PATH`) should additionally sit behind Cloudflare Access. Protect `/admin` too, since it only redirects.

## Photos of tasks

Photos that families attach to tasks are stored on the private disk `task-images` (`storage/app/private/task-images/{family}/{task}/{photo}.webp`), never under `public/`. The app only serves them to signed-in members of the same family (`Cache-Control: private`). Keep `storage/` on a persistent volume (the Coolify compose file mounts `app-storage`) and include it in backups.

Limits live in `config/familyos.php` (`task_images`): 10 photos per task, 10 MB per upload, longest side 2048 px. PHP's upload limits in the image (`PHP_UPLOAD_MAX_FILE_SIZE=25M`, `PHP_POST_MAX_SIZE=30M`) are above that. Every photo is decoded and saved again as WebP, which drops EXIF/GPS data; the image needs the PHP extensions `gd` (with WebP) and `exif`.

## Legal pages

An instance that other families use needs an imprint, a privacy policy and terms of use (in the EU at least). FamilyOS keeps them out of the repository: the operator writes them in the admin area under **Legal pages**, one page per type and language. A new page starts from a template with `[PLACEHOLDERS]` (English and German in `resources/legal/`; other languages start from English). Replace every placeholder and delete what does not apply. The templates are a starting point, not legal advice.

- Pages are Markdown; HTML is escaped.
- Visitors get their language, else English, else any language that exists.
- `/legal/imprint`, `/legal/privacy` and `/legal/terms` show them. The footer of every page and every mail links the pages that exist; without any, nothing is shown.
- Pages hosted elsewhere: set `INSTANCE_IMPRINT_URL` etc. instead; `/legal/<type>` then redirects there.

Write the legal pages before you set `REGISTRATION_OPEN=true`.

## Deleted families

A family that a parent deleted is removed for good 30 days later. The app does this itself at most once an hour after a request (no scheduler container needed). To run it independently of traffic, add a daily cron job or Coolify scheduled task with:

```bash
php artisan families:purge
```

## Landing page and search engines

Guests on `/` see the public landing page; signed-in people get the home page of the app. The landing page exists in every UI language (`/` in English, `/?lang=de|fr|es` for the others) with canonical and `hreflang` links, Open Graph tags and JSON-LD (`SoftwareApplication`).

- `/robots.txt` allows the landing page and keeps crawlers out of the admin area, `/admin`, `/api/`, `/account`, `/family`, `/invite/`, `/login/…` and the page of every active module (e.g. `/tasks`), and points to the sitemap.
- `/sitemap.xml` lists the landing page in every indexed language.
- `/llms.txt` is a short English summary for AI crawlers.
- `/og-image` serves the preview image uploaded in the admin area (404 when there is none; the landing page then uses the app icon).
- Every other response carries `X-Robots-Tag: noindex, nofollow`, so the app, sign-in, API and admin never end up in a search index.

All of this works without any setup. Admins can adjust it in the admin area, see [SEO settings](SEO).

All URLs come from `APP_URL`. Submit `https://<your domain>/sitemap.xml` in Google Search Console if you want the instance to be found.

## Wiki

The wiki is built from `handbuch/` by `scripts/build-wiki.py`. The workflow `.github/workflows/wiki.yml` runs it on every push to `main` that changes `handbuch/`, so the wiki is never edited by hand. On a new repository, create any first page in the Wiki tab once; the workflow overwrites it.

## Moving to a new domain

The app was renamed from FamilyTask to FamilyOS. An instance that already runs under another domain moves like this:

1. Before the move: open the app on every device while online, so the offline queue is empty.
2. Set `APP_URL` (and `APP_NAME`) in Coolify to the new values, add the new domain to the `app` service and redeploy.
3. Redirect the old domain with **301** to the same path on the new one, for at least 12 months (Cloudflare redirect rule, not in the app).
4. Move the Cloudflare Access application for the admin area to the new hostname.

What users notice:

- **Passkeys** are bound to the domain: sign in once with a magic link, then set up a new passkey (the app offers it).
- **Push notifications** and the service worker are bound to the domain: turn notifications on again on the new domain.
- **Installed home screen apps** keep pointing to the old domain: remove them and install the app again from the new domain.
- Magic links and invitations sent before the move point to the old domain. Request a new link if one fails.
