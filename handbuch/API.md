# API

The PWA uses the JSON API under `/api` with its session cookie (Laravel Sanctum). Native apps use tokens (see [Sign-in for native apps](#sign-in-for-native-apps)). All logic lives in the backend; the API returns the same data the web pages use.

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/instance` | Public, no sign-in: `name`, `version`, `api_version` (raised only when a change breaks released apps), `url`, `operator`, `contact_email`, `registration_open`, `registration` (`open`, `invite` or `closed`), `locales`, active `modules` (`key`, `label`), `legal` (URLs of `imprint`, `privacy`, `terms` that exist), `notice`, `limits` (`members`, `open_tasks`, `recipes`; `null` = no limit), `push` (`app_push`: the server can push to the iPhone app, `web_push`, `vapid_public_key`) |
| POST | `/api/auth/magic-link` | Public: ask for a sign-in link for an app (`email`, `code_challenge`). Always 202, whether the address exists or not |
| POST | `/api/access-requests` | Public, only with `registration` = `invite` (else 404): ask for an invitation to the instance (`first_name`, `last_name`, `email`, optional `phone`, `message` up to 1000 characters). Always 202, whether the address is known or not. The person then confirms the address with the link from the email |
| POST | `/api/access-requests/{token}/confirmation` | Public: confirm the address with the token from that email; only then admins hear about the request. 410 if the link is no longer valid |
| POST | `/api/invitations/{token}` | Public: accept an invitation (into a family or to the instance) from an app (`code_challenge`); mails a sign-in link to the invited address. 202, or 410 when the invitation is no longer valid |
| POST | `/api/auth/token` | Public: exchange the link for an API token (`token` from the link, `code_verifier`, `device_name`, `age_confirmed` for new accounts). 201 with `token`, 410 when the link cannot be used, 422 with `age_confirmed` when a new person has to confirm their age (the link stays usable) |
| DELETE | `/api/auth/token` | Sign out this app (or the browser session) |
| GET | `/api/auth/tokens` | Signed-in apps of the account: `id`, `name`, `current`, `created_at`, `last_used_at`, `expires_at`; never the token |
| DELETE | `/api/auth/tokens/{id}` | Sign out one of the own apps |
| GET | `/api/me` | Signed-in account, its member and family |
| PATCH | `/api/me` | Change the language (`locale`: `en`, `de`, `fr`, `es`) |
| GET | `/api/passkeys` | The signed-in account's passkeys (`id`, `name`, `created_at`, `last_used_at`; never the credential) |
| GET | `/api/modules` | Active modules in navigation order: `key`, translated `label`, `web_path`, `api_prefix` |
| GET | `/api/family` | Family (`id`, `name`, `deletion_requested_at`, `deletion_due_at`, `updated_at`) |
| POST | `/api/family` | Create a family (`family_name`, `name`) |
| PATCH | `/api/family` | Rename (`name`, parents only) |
| GET | `/api/family/export` | Export of the whole family (parents only): `family`, `members` (with account email), `invitations`, `modules.<key>` from every module with family data. No secrets. Rate-limited (10 per hour). |
| POST | `/api/family/deletion` | Ask to delete the family (parents only, `confirmation` = family name). The family shows `deletion_requested_at` and `deletion_due_at` (30 days later). |
| DELETE | `/api/family/deletion` | Keep the family (parents only) |
| DELETE | `/api/me` | Delete the own account right away (`confirmation` = own email address). 422 for the last parent with an account while others still have one. |
| PUT | `/api/me/ai-consent` | Whether what this person shares from an app may go to the family's AI provider: `provider` (the one shown to them) and `allowed`. 422 when the family uses another one by now. `GET /api/me` returns the state as `ai` (`provider`, `provider_name`, `consent` = `true`, `false` or `null` = not asked yet; `ai` is `null` without an AI key). |
| GET | `/api/family/mail` | The family's mail account for family notifications (parents only) or `null`: `host`, `port`, `encryption`, `username`, `has_password`, `from_address`, `from_name`, `enabled`, `daily_limit`, `sent_today`, `last_verified_at`, `last_failure_at`. The password is never returned. |
| PUT | `/api/family/mail` | Save it (parents only): `host`, `port` (587 or 465), `username`, `password` (required the first time, empty keeps it), `from_address`, optional `from_name`, `enabled`, `daily_limit` (1–500). Hosts in private networks are refused. |
| DELETE | `/api/family/mail` | Remove it (parents only) |
| POST | `/api/family/mail/test` | Send a test mail to the requesting parent (5 per hour) |
| GET | `/api/me/notifications` | Notification types with translated `label` and the chosen `channel` (`push`, `mail`, `both`, `none`) |
| PUT | `/api/me/notifications` | Change them: `preferences` = `{ "<type>": "<channel>" }` |
| GET | `/api/members` | Members; `?since=<ISO 8601>` returns changes since then, including removed members (`deleted_at`) |
| POST | `/api/members` | Add (`name`, `role`: `parent`/`child`, optional `id` as UUID for offline creation) |
| PATCH | `/api/members/{id}` | Change `name`/`role` |
| DELETE | `/api/members/{id}` | Remove (soft delete) |
| POST | `/api/members/{id}/avatar` | Set or replace the profile picture (multipart: `image` as JPEG, PNG or WebP up to 10 MB; the member itself or a parent). Stored as a square WebP of at most 512 px without metadata. Returns the member; its `avatar_url` changes with every picture (`null` without one). |
| GET | `/api/members/{id}/avatar` | The picture (`image/webp`, `Cache-Control: private`), only for members of the family |
| DELETE | `/api/members/{id}/avatar` | Remove the picture and its file (the member itself or a parent) |
| POST | `/api/members/{id}/invitation` | Invite an `email` into the member; for a child `parental_consent: true` is required |
| GET | `/api/tasks` | Tasks; `?since=<ISO 8601>` returns changes since then, including deleted tasks (`deleted_at`). Optional, can be combined: `q` (search in title, note and subtask titles, up to 100 characters), `assignee` (member UUID: tasks for that member plus tasks for everyone; `everyone`: only tasks without assignees), `status` (`open`, `done`, `all` = default), `sort` (`oldest` = default, `newest`, `due` = longest overdue first, `due_latest` = latest due date first, `title`, `smart` = pinned first, then by due date, like the task page). Unknown values return 422. |
| POST | `/api/tasks` | Create (`title`, optional `notes`, `due_on` as `YYYY-MM-DD`, `repeat_days` (1–365, `null` = does not repeat), `assignee_ids` (list of member UUIDs, empty = for everyone), `pinned` (bool), `subtasks` (list of `{id?, title}`, up to 50), `id` as UUID for offline creation). Sending the same `id` again returns the existing task (200) instead of a duplicate. The older `assignee_id` (one member) is still accepted. |
| PATCH | `/api/tasks/{id}` | Change `title`, `notes`, `due_on`, `repeat_days` (`null` ends the repetition), `assignee_ids` (replaces the whole list), `pinned` (creator or parent). Fields not sent stay as they are. |
| DELETE | `/api/tasks/{id}` | Delete (soft delete; creator or parent) |
| PUT | `/api/tasks/{id}/done` | Tick off (any family member). Ticking off a done task changes nothing. With `repeat_days` the server creates the next task in the same step; load the list again to get it (`repeated_from_id` names the task it follows). |
| DELETE | `/api/tasks/{id}/done` | Reopen (any family member). Deletes the next task of a repeating one, unless someone has already changed it. |
| POST | `/api/tasks/{id}/subtasks` | Add a subtask (`title`, optional `id` as UUID; creator or parent). Same `id` again returns the existing subtask (200). |
| PATCH | `/api/tasks/{id}/subtasks/{subtask}` | Rename (`title`; creator or parent) |
| DELETE | `/api/tasks/{id}/subtasks/{subtask}` | Delete (soft delete; creator or parent) |
| POST | `/api/tasks/{id}/images` | Upload a photo (multipart: `image` as JPEG, PNG or WebP up to 10 MB, optional `id` as UUID; creator or parent; up to 10 per task). Same `id` again returns the existing photo (200). Stored as WebP without metadata. |
| GET | `/api/tasks/{id}/images/{image}` | The photo (`image/webp`, `Cache-Control: private`), only for members of the family |
| DELETE | `/api/tasks/{id}/images/{image}` | Delete a photo and its file (creator or parent) |
| PUT | `/api/tasks/{id}/subtasks/{subtask}/done` | Tick off (any family member; idempotent) |
| DELETE | `/api/tasks/{id}/subtasks/{subtask}/done` | Reopen (any family member) |
| GET | `/api/recipes` | Recipes; `?since=<ISO 8601>` returns changes since then, including deleted recipes (`deleted_at`). Optional: `q` (every word must appear in title, note, tags or an ingredient, up to 100 characters), `category`, `tag`, `sort` (`newest` = default, `stars`, `title`) |
| GET | `/api/recipes/{id}` | One recipe: `title`, `description`, `source_url` (http/https), `category`, `portions`, `prep_minutes`, `ingredients` (`id`, `amount`, `amount_max` = upper end of a range such as 1–2 or `null`, `unit`, `name`, `note`), `steps` (list of texts), `tags`, `stars` (average or `null`), `ratings` (`member_id`, `stars`), `image_url`, `thumb_url`, `created_by_id`; only here `shopping_preselected`: IDs of the ingredients to tick at first for the shopping list, `null` without the shopping module |
| POST | `/api/recipes` | Create. Only `title` is required. `category`: `main`, `starter`, `soup`, `salad`, `side`, `dessert`, `baking`, `snack`, `drink`, `other` (default). `portions` 1–100 (default 4). Up to 100 `ingredients` and `steps`, up to 10 `tags`. `ingredients_text` (one ingredient per line, e.g. `500 g flour (sifted)`) can replace `ingredients`. Optional `image` (multipart) and `id` as UUID; the same `id` again returns the existing recipe (200). `import` (ID of a recipe import) takes over its picture as the photo, unless `image` or `remove_image=1` is sent, and discards the import. |
| PATCH | `/api/recipes/{id}` | Change (creator or parent). Fields not sent stay as they are; `ingredients`, `steps` and `tags` replace the whole list. |
| DELETE | `/api/recipes/{id}` | Delete (soft delete, the photo for good; creator or parent) |
| PUT / DELETE | `/api/recipes/{id}/rating` | Set (`stars` 1–5) or remove the own rating (any family member) |
| POST / DELETE | `/api/recipes/{id}/image` | Set or replace (multipart `image`, JPEG, PNG or WebP up to 10 MB) or remove the photo (creator or parent) |
| GET | `/api/recipes/{id}/image/{size}` | The photo (`full` or `thumb`, `image/webp`), only for members of the family |
| POST | `/api/recipe-imports` | Read a recipe from `url` (web page or public TikTok, Instagram or Facebook video; text around the link is dropped; optional `text` shared with it), or from `text` (up to 20,000 characters), or from `image` (multipart). Optional `id` as UUID; the same `id` returns the same import. Answers 202 at once, reading continues afterwards. At most 3 at a time per member. Apps send `can_ask_ai_consent: true`: while the person has not answered, the request reads nothing and returns 409 with `ai_consent` (`provider`, `provider_name`, `privacy_url`); ask, save the answer with `PUT /api/me/ai-consent` and send the request again. |
| GET | `/api/recipe-imports/{id}` | Status for the member who started it: `status` (`reading`, `ready`, `failed`), `kind`, `source_url`, `error` (`needs_key`, `declined` = the person did not allow AI, `unreachable`, `no_recipe`, `invalid_key`, `quota`, `daily_limit`, `failed`), `error_message` (translated), `draft` (the fields of `POST /api/recipes`; nothing is saved yet), `image_url` (picture of the video or page, else one created by AI, or `null`), `image_generated` |
| GET | `/api/recipe-imports/{id}/image` | That picture (`image/webp`), only for the member who started the import |
| GET | `/api/recipe-imports` | Own open imports; `meta.ai_available` tells whether the family has an AI key. Links to pages with recipe data work without one. |
| DELETE | `/api/recipe-imports/{id}` | Discard, also after saving the recipe |
| POST | `/api/recipes/{id}/shopping` | Put ingredients on the shopping list: `ingredient_ids` (UUIDs of this recipe's ingredients, others are ignored). Answers `added`. 404 without the shopping module. |
| GET | `/api/shopping` | The whole list at once. `products`: `name`, `category`, `shop`, `brand`, `quantity` (`null` = not on the list), `note`, `got` (in the trolley), `times_bought`, `days_since` (last purchase), `due` (probably needed again), `starter` (suggestion for new families); common products the family never bought are included. `shops`: own shops first. |
| PUT | `/api/shopping/items` | Change one product, identified by `name` (upper and lower case count as the same; created when new). Only the fields sent change: `quantity` (0–99, 0 = off the list), `got`, `note`, `shop`, `brand`, `category`, `hidden` (no longer suggest). Every request states the wanted result, so it can be replayed. Answers the product, or `null` when there is nothing to show. |
| POST | `/api/shopping/trips` | Finish shopping: everything with `got` becomes a purchase. `id` is a UUID chosen by the client; the same `id` again changes nothing. Answers `bought`. |
| DELETE | `/api/shopping/trips/{id}` | Take a finished trip back (within 24 hours) |
| GET / PUT / DELETE | `/api/family/ai` | The family's AI key (parents): `provider`, `last4`, `model`, `daily_limit`, `used_today`, `last_verified_at`, or `null`; `meta.providers` lists the providers to choose from (`key`, `name`, `console`). PUT takes `provider` (default `anthropic`) and `api_key` and checks it with the provider. The key is never returned. |
| POST | `/api/family/ai/test` | Check the saved key (parents) |
| POST | `/api/push-subscriptions` | Save the browser's push subscription (`endpoint`, `keys.p256dh`, `keys.auth`, optional `content_encoding`). Only endpoints of known push services. |
| DELETE | `/api/push-subscriptions` | Remove it (`endpoint`) |
| PUT | `/api/push-device` | Only for apps (403 with a session cookie): turn on push for this app with the `device_token` from Apple (hex). Send it on every start, Apple may change it. It ends with the app's token. |
| DELETE | `/api/push-device` | Turn push off for this app, it stays signed in |

## Offline sync

A task in the answer carries `repeat_days`, `repeated_from_id`, `assignee_ids`, `pinned_at`, its `subtasks` (each with `id`, `title`, `position`, `completed_at`, `completed_by_id`) and its `images` (each with `id`, `url`, `width`, `height`, `size`). A change to its assignees, subtasks or photos also updates the task's `updated_at`, so `?since=` returns the whole task again.

Records use UUIDs chosen by the server or the client, `updated_at` and soft deletes. A client stores `meta.server_time` from the last sync and asks for `?since=` that value next time. Members and tasks of other families answer 404.

All writes are idempotent, so an offline client can replay its queue after a lost connection: creating with the same `id`, ticking off twice or reopening twice gives the same result. A 404 on replay means the task was deleted meanwhile; the client drops that change.

## API parity

Native apps must be able to do everything the browser can. `tests/Feature/ApiParityTest.php` lists every web route of the app: it is either a pure page, or names its API counterpart. A new web route fails the test until it has one. Still missing (next step of the FamilyOS rename): magic-link sign-in with tokens for apps, accepting invitations and sign-out/revoke through the API.

## Sign-in for native apps

1. The app creates a random secret (`code_verifier`, 43–128 characters of `A–Z a–z 0–9 . _ ~ -`), keeps it, and sends its SHA-256 as 64 lower-case hex characters (`code_challenge`) with `POST /api/auth/magic-link`.
2. The mail contains a link to `/app/login/{token}`. iOS opens it in the app (Universal Link, needs `IOS_APP_ID`). Otherwise the page shows a button that opens `familyos://login/{token}`, and one to sign in to the browser instead.
3. The app sends the token from the link and its `code_verifier` to `POST /api/auth/token` and stores the returned token in the Keychain. Another app that catches the link cannot use it.
4. Every request carries `Authorization: Bearer <token>`. A token expires after 90 days without use.

**Test account with a code:** if `code_login` in `GET /api/instance` is `true`, `POST /api/auth/code` (`email`, `code`, `device_name`) returns a token for the sample account of [app reviews](Operations#app-review) and for no other. 5 tries per minute and 20 per hour per IP address.

Links have the same rules and limits as in the browser: 15 minutes, once, only the newest one works.
