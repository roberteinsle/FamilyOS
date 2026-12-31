# Sign-in

FamilyOS has no passwords.

- **Magic link:** enter your email on `/login`. If the address may sign in, a link arrives that is valid for 15 minutes and works once. Opening it shows a button; only pressing it signs you in (mail scanners open links in advance). The answer on the page is always the same, whether the address exists or not.
- **Passkey:** after the first sign-in by link, the app offers to set up a passkey (fingerprint, face or device PIN). Next time, "Sign in with passkey" or the email field's autofill signs you in directly. **Profile menu → Passkeys** lists your passkeys (name, added, last used) and adds one for another device.
- **Phone app:** the app asks for a link in the same way; the link opens the app instead of the browser. **Profile menu → Passkeys** lists the phones that are signed in to the app. Lost a phone? Sign it out there. An app that is not used for 90 days has to sign in again.
- **Registration:** with `REGISTRATION_OPEN=true` every address can create an account. With `false` only the `ADMIN_EMAIL` address and people with an invitation can. Before the account is created, new people confirm that they are at least 16 years old; the app stores when, never a date of birth. Existing accounts and children invited by a parent are not asked. The terms of use and the privacy policy are linked next to the button. If someone never finishes, nothing stays: expired links are deleted with their address, at most about an hour later while the app is in use.
- **Admin:** the account with the `ADMIN_EMAIL` address becomes admin on its first sign-in. Admins see an "Admin area" link in the header.

## Admin area

The admin area lives under `/verwaltung` (change with `ADMIN_PATH`); `/admin` redirects there. Only admins get in, and only with a passkey:

1. Sign in with a magic link using the `ADMIN_EMAIL` address.
2. Open the admin area. Without a passkey the app asks you to set one up; after that you are in.
3. Every new session that was started with a magic link asks you to confirm with your passkey before the admin area opens. Signing in with the passkey directly skips that step.

Lost every passkey? On the server (e.g. the Coolify terminal) run `php artisan account:reset-passkeys <email>`, then sign in with a magic link and set up a new passkey.

The admin area has the same rate limit as the app (120 requests per minute per IP address). Operators should also put it behind Cloudflare Access (see [Operations](Operations)).

Limits: 5 link requests per minute and 30 per hour per IP address, 3 per address in 10 minutes, 10 link openings per minute per IP address. An address without an account gets at most 5 registration links per day, and the instance has a daily limit for them (`MAIL_MAX_REGISTRATIONS_PER_DAY`).
