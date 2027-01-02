# Sign-in

FamilyOS has no passwords.

- **Magic link:** enter your email on `/login`. If the address may sign in, a link arrives that is valid for 15 minutes and works once. Opening it shows a button; only pressing it signs you in (mail scanners open links in advance). The answer on the page is always the same, whether the address exists or not.
- **Passkey:** after the first sign-in by link, the app offers to set up a passkey (fingerprint, face or device PIN). Next time, "Sign in with passkey" or the email field's autofill signs you in directly. **Profile menu → Passkeys** lists your passkeys (name, added, last used) and adds one for another device.
- **Phone app:** the app asks for a link in the same way; the link opens the app instead of the browser. **Profile menu → Passkeys** lists the phones that are signed in to the app. Lost a phone? Sign it out there. An app that is not used for 90 days has to sign in again.
- **Test account with a code:** only for operators who have their own app reviewed, see [Operations](Operations#app-review).
- **Registration:** `REGISTRATION_MODE` decides who can create an account: `open` (every address), `invite` (people ask for an invitation, see below) or `closed` (no requests). The `ADMIN_EMAIL` address and people invited by their family always can. This holds for the website, sign-in links and the phone app alike. Before the account is created, new people confirm that they are at least 16 years old; the app stores when, never a date of birth. Existing accounts and children invited by a parent are not asked. The terms of use and the privacy policy are linked next to the button. If someone never finishes, nothing stays: expired links are deleted with their address, at most about an hour later while the app is in use.
- **Admin:** the account with the `ADMIN_EMAIL` address becomes admin on its first sign-in. Admins see an "Admin area" link in the header.

## Requesting an invitation

With `REGISTRATION_MODE=invite` the landing page and the sign-in page link the form **Request an invitation** (`/request-invitation`): first name, last name, email, phone (optional) and a short answer to "How do you know us?".

1. The person gets an email and confirms the address with a button. Until then nobody else hears about the request, and it does not appear in the admin area. The link is valid for 7 days; sending the form again sends a new one.
2. Then every admin gets an email with the name of the person. All other details stay in the admin area. The person gets a second email: thank you, the invitation link follows as soon as the invitation is approved.
3. In the admin area under **Requests**, choose **Send invitation** or **Decline**. Waiting requests come first; the menu shows how many there are.
4. The invitation goes to the address from the form, works once and is valid for 7 days. Opening it and pressing "Accept invitation" sends a sign-in link to the same address; signing in creates the account. The person can also simply enter the invited address on the sign-in page or in the phone app. **Send again** creates a new link and ends the old one.
5. Declined people get no email, and an invitation already sent stops working. Another request from a declined address is ignored until the old one is deleted. People who ask again while they are waiting get the second email once more, invited people get a sign-in link.
6. The trash icon deletes a request for good. An invitation already sent stops working, an existing account stays, and the address can ask again right away.

Invited people create their family and invite its members themselves (see [Family](Family)); those invitations need no approval.

**Form and guide** (button at the top of the page) sets whose name the question uses ("How do you know Erika?"), the full name in the second email ("as soon as Erika Mustermann has approved the invitation") and, if you have one, the address of your own guide to setting up a server, with its language. The landing page links that guide under "Host it yourself", next to this handbook. All of this is stored in the database of this instance only.

Requests nobody confirms are deleted after 7 days, all others 30 days after the decision, or together with the account. Confirmed requests stay until you decide. The form always gives the same answer, so it does not reveal whether an address is known; people who already have an account get a sign-in link instead. Limits: 3 requests per minute and 10 per hour per IP address, 3 confirmation emails per address and day, and a daily limit for the instance (`MAIL_MAX_ACCESS_REQUESTS_PER_DAY`, default 50).

## Admin area

The admin area lives under `/verwaltung` (change with `ADMIN_PATH`); `/admin` redirects there. Only admins get in, and only with a passkey:

1. Sign in with a magic link using the `ADMIN_EMAIL` address.
2. Open the admin area. Without a passkey the app asks you to set one up; after that you are in.
3. Every new session that was started with a magic link asks you to confirm with your passkey before the admin area opens. Signing in with the passkey directly skips that step.

Lost every passkey? On the server (e.g. the Coolify terminal) run `php artisan account:reset-passkeys <email>`, then sign in with a magic link and set up a new passkey.

The admin area has the same rate limit as the app (120 requests per minute per IP address). Operators should also put it behind Cloudflare Access (see [Operations](Operations)).

Limits: 5 link requests per minute and 30 per hour per IP address, 3 per address in 10 minutes, 10 link openings per minute per IP address. An address without an account gets at most 5 registration links per day, and the instance has a daily limit for them (`MAIL_MAX_REGISTRATIONS_PER_DAY`).
