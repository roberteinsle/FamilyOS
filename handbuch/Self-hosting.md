# Self-hosting

FamilyOS runs from one Docker image. You can use a hosted instance or run your own on a server, a NAS or a Raspberry Pi (64-bit). Both run exactly the same code; everything that differs between instances is configuration.

## What you need

- A machine with **Docker** and the Docker Compose plugin (`linux/amd64` or `linux/arm64`, at least 1 GB RAM).
- A **domain with HTTPS**, for example `familyos.example.com`. Passkeys, the service worker (offline use, installing the app) and push notifications only work over HTTPS.
- An **SMTP account** for the sign-in links and invitations. Without mail nobody can sign in. Any provider works; see [Mail](#mail).
- About 15 minutes.

## Quick start

1. Create a folder, for example `~/familyos`, and change into it.
2. Download `deploy/docker-compose.selfhost.yml` from the repository and save it there as `compose.yaml`.
3. Download `deploy/selfhost.env.example` and save it there as `.env`.
4. Generate the app key once and put the output into `APP_KEY` in `.env`:
   `docker run --rm --entrypoint php <image> artisan key:generate --show`
   (`<image>` is `FAMILYOS_IMAGE` from `.env`). Never change it afterwards.
5. Fill in `.env`: at least `FAMILYOS_IMAGE`, `APP_URL`, `ADMIN_EMAIL`, `DB_PASSWORD` (a long random string) and the `MAIL_*` values.
6. `docker compose up -d` – the database starts first, then the app runs its migrations.
7. Point your reverse proxy with HTTPS at `127.0.0.1:8080` (see [Reverse proxy](#reverse-proxy)).
8. Open `APP_URL`, sign in with `ADMIN_EMAIL` and set up a passkey when the app offers it.
9. Open the admin area (`/verwaltung`) and work through the **Setup check** on its dashboard.
10. Optional: turn on push notifications and write your legal pages (below).

`docker compose ps` shows both services as `healthy` when everything runs.

## Configuration

All settings come from `.env`. Nothing instance-specific is in the code.

| Variable | Required | Purpose |
|---|---|---|
| `FAMILYOS_IMAGE`, `FAMILYOS_TAG` | yes | Image and tag (`latest`, or `sha-…` for a fixed version) |
| `APP_URL` | yes | Public `https://` address. Passkeys are bound to this domain. |
| `APP_KEY` | yes | Encryption key; generate once, never change |
| `APP_NAME` | | Name shown in the app and in mails (default `FamilyOS`) |
| `ADMIN_EMAIL` | yes | First admin account |
| `ADMIN_PATH` | | Path of the admin area (default `verwaltung`) |
| `REGISTRATION_MODE` | | Who can create an account: `invite` (default, people ask for an invitation and you decide), `open` (everyone) or `closed` (no requests). `ADMIN_EMAIL` and people invited by their family always can. See [Sign-in](Sign-in#requesting-an-invitation). Replaces `REGISTRATION_OPEN`, which is no longer read. |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | yes | Database of the `db` service |
| `MAIL_*` | yes | SMTP for sign-in links and invitations |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` | | Web Push; without them the app works without notifications |
| `TRUST_CLOUDFLARE` | | `true` only when the server is reachable through Cloudflare alone |
| `FAMILY_MAX_MEMBERS`, `FAMILY_MAX_OPEN_TASKS`, `FAMILY_MAX_RECIPES`, `FAMILY_MAX_SHOPPING_PRODUCTS` | | Limits per family (default 12, 500, 1000 and 1000, `0` = no limit) |
| `AI_PROVIDERS`, `AI_MODEL`, `AI_MODEL_OPENAI`, `AI_MODEL_GOOGLE`, `AI_MODEL_OPENROUTER`, `AI_IMAGE_MODEL_*`, `FAMILY_MAX_AI_REQUESTS_PER_DAY` | | AI providers families can choose from, the model of each for reading recipes and for creating pictures, and requests per family and day (default 30). The key comes from each family, see [AI key](AI). |
| `MAIL_MAX_INVITATIONS_PER_DAY`, `MAIL_MAX_REGISTRATIONS_PER_DAY`, `MAIL_MAX_ACCESS_REQUESTS_PER_DAY` | | Invitations and registration links per day to people without an account (default 200 each) and requests for an invitation per day (default 50), for the whole instance (`0` = no limit). Sign-in links of existing accounts never count. The log shows a warning when a limit is reached. |
| `FAMILY_MAIL_ALLOW_PRIVATE_HOSTS` | | `true` lets families use a mail server in your private network for their notifications (off by default against SSRF) |
| `INSTANCE_*` | | Operator, contact, external legal pages, notice banner (see [Operations](Operations)) |
| `FAMILYOS_BIND`, `FAMILYOS_PORT` | | Where the app listens on the host (default `127.0.0.1:8080`) |

After changing `.env`: `docker compose up -d` again.

## On Coolify

With [Coolify](https://coolify.io) on your server, FamilyOS needs these steps:

1. Create a PostgreSQL 18 database as its own resource and start it. Turn on its daily backup.
2. In the same project add a **Docker Compose Empty** resource and paste `deploy/docker-compose.coolify.yml`.
3. Give the `app` service your domain with port 8080, for example `https://familyos.example.com:8080`. Visitors still use the address without the port.
4. Fill in the environment variables: `APP_IMAGE` (same value as `FAMILYOS_IMAGE` above), `APP_NAME`, `APP_URL`, `APP_KEY` (see step 4 of the quick start), `ADMIN_EMAIL`, `REGISTRATION_MODE`, `DB_HOST` (internal host name of the database), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` and the `MAIL_*` values.
5. Deploy, open your address and continue with step 8 of the quick start.

Photos are in the volume `app-storage`, not in the database: include it in your backup.

## Mail

FamilyOS sends sign-in links and invitations through the mailer configured in `.env`. Credentials only ever live there, never in the repository or the database.

Any SMTP account works:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=…
MAIL_PASSWORD=…
MAIL_FROM_ADDRESS=familyos@example.com
MAIL_FROM_NAME=FamilyOS
```

Port 587 uses STARTTLS; for port 465 also set `MAIL_SCHEME=smtps`.

**Amazon SES over SMTP** (what the hosted instance uses):

1. Verify the sending domain in SES and publish the DKIM records SES shows. Add SPF (`include:amazonses.com`) and a DMARC record for the domain.
2. Request production access, so SES leaves the sandbox and can mail any address.
3. Create SMTP credentials in the SES console (they differ from normal AWS access keys). Limit the IAM user to `ses:SendRawEmail` for the verified identity.
4. Set `MAIL_HOST=email-smtp.<region>.amazonaws.com`, `MAIL_PORT=587`, `MAIL_USERNAME`/`MAIL_PASSWORD` from step 3 and a `MAIL_FROM_ADDRESS` on the verified domain.
5. Send bounce and complaint notifications (SNS) to the operator's mailbox and watch the SES reputation dashboard.

Test it by requesting a sign-in link for `ADMIN_EMAIL`.

## Push notifications

Generate a key pair once and put both lines into `.env`:

```
docker compose exec app php artisan push:vapid-keys
```

Then `docker compose up -d`. Never change the keys afterwards: every device would have to turn notifications on again. Set `VAPID_SUBJECT` to a `mailto:` address or your `https://` URL.

## Reverse proxy

The app listens on `127.0.0.1:8080` only. A reverse proxy in front of it provides HTTPS. Make sure the app cannot be reached **around** the proxy (no open port 8080 to the internet), otherwise protections in front of it, such as Cloudflare Access, can be bypassed.

**Caddy** (gets certificates by itself):

```
familyos.example.com {
    reverse_proxy 127.0.0.1:8080
}
```

**Traefik or Coolify:** remove the `ports` entry from `compose.yaml`, put the `app` service into the proxy network and route your domain to port `8080` of the container.

**Cloudflare Tunnel:** run `cloudflared` with an ingress rule `familyos.example.com → http://localhost:8080` and set `TRUST_CLOUDFLARE=true`. The server then needs no open ports at all.

### Protect the admin area (recommended)

The admin area checks sign-in, admin rights and a passkey itself. For an instance on the internet we recommend an additional login in front of `/verwaltung` and `/admin` (the old path redirects), for example a Cloudflare Access application or your proxy's basic auth. It is a recommendation, not a requirement.

## Legal pages

If other families use your instance, you usually need an imprint, a privacy policy and terms of use. Fill in your details once in the admin area under **Legal** and generate the pages in every language. See [Operations](Operations#legal-pages).

## Backups

Back up the database and the `app-storage` volume (it holds the task photos and profile pictures), at least daily, and keep copies off the machine.

```
# Database dump (compressed)
docker compose exec -T db pg_dump -U familyos -Fc familyos > familyos-$(date +%F).dump

# Uploaded and generated files
docker run --rm -v familyos_app-storage:/data -v "$PWD":/backup alpine \
  tar czf /backup/storage-$(date +%F).tar.gz -C /data app
```

(The volume name is `<folder>_app-storage`; `docker volume ls` shows it.)

**Test the restore once a month** on another machine or folder:

```
docker compose up -d db
docker compose exec -T db pg_restore -U familyos -d familyos --clean --if-exists < familyos-YYYY-MM-DD.dump
docker compose up -d
```

Then sign in and check that the family and its data are there. A backup you never restored is not a backup.

## Upgrades and rollback

```
docker compose pull && docker compose up -d
```

Migrations run on start. Make a backup first. To go back, set `FAMILYOS_TAG` to the previous `sha-…` tag and run `docker compose up -d` again. A migration that changed the data model may need the database backup from before the upgrade.

## Logs and health

- `docker compose logs -f app` shows the app's log (errors included; mail credentials and tokens are never logged).
- `https://<your domain>/up` answers 200 when the app runs.
- The **Setup check** on the admin dashboard lists missing configuration: mail, push keys, HTTPS, legal pages.

## Housekeeping

Deleted families are removed for good 30 days after the request, expired sign-in links and unaccepted invitations as soon as they are no longer valid. The app does this itself, at most once an hour after a request. To make it independent of traffic, add a daily cron job:

```
docker compose exec -T app php artisan families:purge
```
