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
| `REGISTRATION_MODE` | Who can create an account: `invite` (default, people ask for an invitation and you decide), `open` (everyone) or `closed` (no requests). `ADMIN_EMAIL` and people invited by their family always can. See [Sign-in](Sign-in#requesting-an-invitation). Replaces `REGISTRATION_OPEN`, which is no longer read. |
| `SOURCE_URL` | Optional `https://` link to the source code, shown on the landing page (AGPL-3.0). Empty: no link. |
| `INSTANCE_OPERATOR`, `INSTANCE_CONTACT_EMAIL` | Optional: who runs this instance. Shown to apps through `GET /api/instance`. |
| `INSTANCE_IMPRINT_URL`, `INSTANCE_PRIVACY_URL`, `INSTANCE_TERMS_URL` | Optional `https://` links to legal pages hosted elsewhere. They win over pages written in the admin area. |
| `INSTANCE_NOTICE` | Optional banner text on every page, e.g. planned maintenance. Empty: no banner. |
| `FAMILY_MAX_MEMBERS`, `FAMILY_MAX_OPEN_TASKS`, `FAMILY_MAX_RECIPES`, `FAMILY_MAX_SHOPPING_PRODUCTS` | Limits per family against abuse (default 12 members, 500 open tasks, 1000 recipes, 1000 different shopping products; `0` = no limit). Checked in the services; the app shows a translated message. |
| `AI_PROVIDERS`, `AI_MODEL`, `AI_MODEL_OPENAI`, `AI_MODEL_GOOGLE`, `AI_MODEL_OPENROUTER`, `AI_IMAGE_MODEL_*`, `FAMILY_MAX_AI_REQUESTS_PER_DAY` | AI providers families can choose from, the model of each for reading recipes and for creating pictures, and requests per family and day (default 30). The key comes from each family, see [AI key](AI). |
| `MAIL_MAX_INVITATIONS_PER_DAY`, `MAIL_MAX_REGISTRATIONS_PER_DAY`, `MAIL_MAX_ACCESS_REQUESTS_PER_DAY` | Invitations and registration links per day to people without an account (default 200 each) and requests for an invitation per day (default 50), for the whole instance (`0` = no limit). Sign-in links of existing accounts never count. The log shows a warning when a limit is reached. |
| `TRUST_CLOUDFLARE` | `true` only when the server is reachable through Cloudflare alone (uses `CF-Connecting-IP`). |
| `DB_*` | PostgreSQL resource in Coolify. |
| `MAIL_*` | SMTP for sign-in and invitation mails, e.g. Amazon SES over SMTP (see [Self-hosting](Self-hosting#mail)). Credentials only in the environment. |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Web Push key pair. Generate once with `php artisan push:vapid-keys` and never change it (every browser would have to turn notifications on again). Without keys the app works without push. |
| `VAPID_SUBJECT` | Contact for the push services, `mailto:` address or `https://` URL. Defaults to `APP_URL`. |
| `IOS_APP_ID` | iPhone app that opens sign-in and invitation links by itself: `<Apple team ID>.<bundle ID>`. Empty: the links open a page with a button for the app. |
| `APNS_KEY`, `APNS_KEY_ID` | Push notifications for that iPhone app: the key for the Apple Push Notification service from your Apple developer account (`.p8` file, base64 encoded in one line) and its ID. One key works for all apps of a team. Team and bundle ID come from `IOS_APP_ID`. Without them the app works without push. |
| `APNS_PRODUCTION` | `true` (default) for TestFlight and the App Store, `false` only for development builds from Xcode. |
| `REVIEW_EMAIL`, `REVIEW_CODE` | Sample account for [app reviews](#app-review). Empty (default): off. |

The admin area (`/verwaltung`, or `ADMIN_PATH`) should additionally sit behind Cloudflare Access. Protect `/admin` too, since it only redirects.

## Photos of tasks

Photos that families attach to tasks are stored on the private disk `task-images` (`storage/app/private/task-images/{family}/{task}/{photo}.webp`), never under `public/`. The app only serves them to signed-in members of the same family (`Cache-Control: private`). Keep `storage/` on a persistent volume (the Coolify compose file mounts `app-storage`) and include it in backups.

Recipe photos work the same way on the private disk `recipe-images` (`storage/app/private/recipe-images/{family}/{recipe}/`), each in two sizes (up to 1600 and 480 pixels).

Limits live in `config/familyos.php` (`task_images`): 10 photos per task, 10 MB per upload, longest side 2048 px. PHP's upload limits in the image (`PHP_UPLOAD_MAX_FILE_SIZE=25M`, `PHP_POST_MAX_SIZE=30M`) are above that. Every photo is decoded and saved again as WebP, which drops EXIF/GPS data; the image needs the PHP extensions `gd` (with WebP) and `exif`.

Profile pictures work the same way on the private disk `member-avatars` (`storage/app/private/member-avatars/{family}/{member}/{picture}.webp`), with a side of at most 512 px (`avatars.side`) and the same upload limit.

## Legal pages

An instance that other families use needs an imprint, a privacy policy and terms of use (in the EU at least). FamilyOS keeps them out of the repository: the operator fills in their details once in the admin area under **Legal** (`/verwaltung/legal`), and the app generates the pages in every UI language (English, German, French, Spanish) from templates in `resources/legal/{type}/{locale}.blade.php`. The templates are a starting point, not legal advice.

The form has three parts:

- **Operator:** name or company with legal form (required), represented by, street and number (required), postcode and city (required), country, email (required), phone, VAT ID, register court and number, the person responsible under § 18(2) MStV (only for editorial content), supervisory authority, professional regulations, and whether you take part in consumer arbitration (with the competent board).
- **Privacy:** hosting provider, email provider for sign-in links and invitations (e.g. Amazon SES), an upstream service such as Cloudflare, how many days server logs and backups are kept (logs required), data protection officer, and the supervisory authority for complaints.
- **Own text:** Markdown placed at the start or end of the imprint and the privacy policy, in every language as written.

**Save** stores the details. **Regenerate imprint**, **Regenerate privacy policy** and **Regenerate terms of use** save as well and then replace that page in every language. Regenerate after you change details. Empty optional fields leave their section out.

The privacy template describes what FamilyOS actually processes: server logs, session and CSRF cookies, the offline cache, magic links (hash only, 15 minutes), passkeys (public key only), signed-in apps (device name, last use, checksum of the key), family data, task photos and profile pictures (re-encoded without metadata), web push (only mentioned when VAPID keys are set), push to the iPhone app (only when `APNS_KEY` is set), requests for an invitation (only with `REGISTRATION_MODE=invite`), system mail, optional family SMTP, recipe import with the family's AI key, retention, export and deletion, and the data subject rights. If you add other services, describe them in the own text at the end.

- Pages are Markdown; HTML is escaped, and the details you enter are shown as plain text.
- Visitors get their language, else English, else any language that exists.
- `/<language>/legal/imprint`, `/<language>/legal/privacy` and `/<language>/legal/terms` show them (for example `/de/legal/imprint`). The footer of every page and every mail links the pages that exist in the reader's language; without any, nothing is shown. Old links without a language (`/legal/imprint`) redirect to the visitor's language.
- Pages hosted elsewhere: set `INSTANCE_IMPRINT_URL` etc. instead; `/<language>/legal/<type>` and `/legal/<type>` then redirect there.

Generate the legal pages before you use `REGISTRATION_MODE=open` or `invite`. The privacy policy has a section on requests for an invitation only with `invite`, so regenerate it after you change the mode.

## Reading video posts

The image contains yt-dlp for the recipe import. Platforms change often: if imports from TikTok, Instagram or Facebook stop working, update to the newest image. The log shows "Video post not readable." with the reason. Outside the image, install yt-dlp yourself and set `YT_DLP_PATH` if it is not in the path.

## Automatic deletion

A family that a parent deleted is removed for good 30 days later. Expired sign-in links and invitations nobody accepted are deleted with their email addresses, imported recipes nobody saved after 14 days, requests for an invitation 30 days after the decision. The app does this itself at most once an hour after a request (no scheduler container needed). To run it independently of traffic, add a daily cron job or Coolify scheduled task with:

```bash
php artisan families:purge
```

## Landing page and search engines

The public landing page has one URL per UI language: `/en`, `/de`, `/fr` and `/es`, each with canonical and `hreflang` links, Open Graph tags and JSON-LD (`WebSite`, `SoftwareApplication`, `FAQPage`). Signed-in people on `/` get the home page of the app. Guests on `/` are redirected (302) to the language they opened last, else their browser language, else English; that makes `/` the `hreflang="x-default"`. Old links with `?lang=de|fr|es|en` redirect permanently (301) to the language path. App, sign-in, API and admin area have no language in the path; they follow the account language.

- `/robots.txt` allows the landing page in every indexed language and keeps crawlers out of the admin area, `/admin`, `/api/`, `/account`, `/family`, `/invite/`, `/login/…` and the page of every active module (e.g. `/tasks`), and points to the sitemap.
- `/sitemap.xml` lists the landing page in every indexed language.
- `/llms.txt` is a short English summary for AI crawlers.
- `/og-image` serves the preview image uploaded in the admin area (404 when there is none; the landing page then uses the built-in image without text).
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

## App review

Only for operators who publish their own build of the iPhone app. The people who check an app for the App Store or for external testers in TestFlight cannot open a link that is mailed to someone else, so they get a sample account with a fixed code:

1. Set `REVIEW_EMAIL` to an address nobody uses on this instance (it gets no mail) and `REVIEW_CODE` to at least 16 random letters or digits. Restart the app. The admin dashboard shows whether the account is ready.
2. The sign-in of the app now offers **Sign in with a code**. Enter address and code in App Store Connect as the sign-in information for the review.

The account belongs to an invented family with tasks, recipes and a shopping list, in English or German. It never sees real data, cannot send invitations or open the admin area, and the code opens no other account. A sign-in more than 24 hours after the last fresh start rebuilds the sample data. Deleting the account in the app works as for everyone; the next sign-in creates it again. The sample family has no AI key, so nothing goes to an AI provider.

Remove both variables to switch it off: the code stops working at once, and the account with its family and sign-ins is deleted within about an hour while the app is in use (or with `php artisan families:purge`).
