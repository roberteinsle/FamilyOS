@if ($v['privacy_intro'])
{!! $v['privacy_intro'] !!}

@endif
## Controller

{!! $v['name'] !!}\
{!! $v['address'] !!}

- Email: {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Phone: {!! $v['phone_link'] !!}
@endif
@if ($v['dpo'])

## Data protection officer

{!! $v['dpo'] !!}
@endif

## In short

{!! $app !!} is a family app: families share tasks in it and stay in the loop. We only process the data needed for that. There is no tracking, no advertising, no analytics and no sharing for advertising purposes. Fonts and scripts are served by the app itself, not by third parties. A family's content is visible to its members only.

## Hosting and server logs

@if ($v['hosting_provider'])
The app runs on servers of:\
{!! $v['hosting_provider'] !!}

We have a data processing agreement with this provider (Art. 28 GDPR).
@else
The app runs on servers managed by the operator.
@endif

For every request, the server briefly stores the IP address, date and time, requested address, status code and the browser identifier. We need this data to detect attacks and fix errors (Art. 6(1)(f) GDPR). The logs are deleted after {{ $v['log_retention_days'] }} days.
@if ($v['cdn_provider'])

## Upstream service

All requests pass through:\
{!! $v['cdn_provider'] !!}

The service protects the app against attacks and overload and sees every request for that, including your IP address (Art. 6(1)(f) GDPR). If the provider is outside the EU, the transfer is based on an adequacy decision (e.g. the EU-US Data Privacy Framework) or on standard contractual clauses.
@endif

## Cookies and storage on your device

The app only sets technically necessary cookies: a session cookie that keeps you signed in and a cookie that protects against forged requests (§ 25(2) no. 2 TDDDG). So the app also works offline, your browser keeps the pages you opened last and changes not yet sent on your device. Signing out clears this storage.@if ($webPush) If you turn push notifications on or off, your browser also remembers this choice for the device; it stays after you sign out so that you are not asked again.@endif

@if ($accessRequests)
## Requesting an invitation

If you request an invitation, we store your first name, last name, email address, your answer to the question how you know us, the language and, if you enter it, your phone number. The phone number is optional. You then confirm your email address with a link; only after that we hear about the request and send you a receipt. We use these details only to decide on the request and to send you the invitation (Art. 6(1)(b) GDPR). Only the people who run this instance can see them.

@endif
## Account and sign-in

For your account we store your email address, your language, the time of your last sign-in and, if you registered yourself, when you confirmed the minimum age. We do not ask for your date of birth. Signing in works without a password:

- **Sign-in link by email:** the link is valid for 15 minutes and only once. We only store an irreversible hash of it.
- **Passkey:** we only store the public key and the name of the passkey. Your fingerprint, face or PIN never leave your device.
- **App on your phone:** we store the name of the device, when the app was last used and a checksum of the sign-in key. The sign-in ends after {{ $appDays }} days without use or as soon as you sign out. The key itself is only on your device.

The legal basis is providing the app (Art. 6(1)(b) GDPR).

## Family and content

We store your family's name, the names and roles of its members (parent or child), invitations with the email address of the invited person and everything you enter in the app, for example tasks with notes, due dates, assignees and subtasks. Photos you attach to tasks or upload as a profile picture are saved anew on upload, which removes metadata such as the camera and the location. Photos are not public and only your family can open them (Art. 6(1)(b) GDPR).

## Importing recipes and AI

When you import a recipe from a link, our server opens that page; its operator sees our server's address, not yours. AI is only used if a parent stores the family's own key for an AI provider of their choice (USA; available: {{ $aiProviders }}). The text, photo or page content to be read is then sent to that provider under the family's own contract; names, accounts and other family data are not sent.@if ($openRouter) OpenRouter passes it on to the operator of the AI model used.@endif If a recipe has no picture, the provider can create one from its title and ingredients; it is labelled as created by AI. We store the key encrypted and do not keep photos sent for reading. Imported recipes nobody saves are deleted after {{ $importDays }} days. The iPhone app asks you first whether the named provider may read what you share; we store your answer with your account, and you can change it in the app at any time. Without a key, no data goes to an AI provider (Art. 6(1)(b) GDPR). Please do not import photos or texts that contain personal data of others.

## Children

Parents add their children to the family and are responsible for their data. Children under 16 only get an account of their own with their parents' consent: a parent invites them and confirms the consent, and we store when that happened. Everyone else confirms when creating the account that they are at least {{ $minimumAge }} years old.
@if ($webPush || $appPush)

## Push notifications
@if ($webPush)

If you turn on push notifications, we store the address your browser assigns for them and the related keys. Notifications go through the push service of your browser's maker (e.g. Apple, Google, Mozilla or Microsoft). The content is encrypted; the service only sees that a message is delivered. The legal basis is your consent (Art. 6(1)(a) GDPR), which you can withdraw at any time in the app or in your browser.
@endif
@if ($appPush)

If you allow notifications in the iPhone app, we store the identifier Apple gives the app on your iPhone for them. Notifications go through Apple's push service. They are encrypted in transit, but Apple can technically read their content, for example the title of a task or recipe. We delete the identifier when you sign out of the app. The legal basis is your consent (Art. 6(1)(a) GDPR), which you can withdraw at any time in the settings of your iPhone.
@endif
@endif

## Emails

@if ($v['mail_provider'])
We send sign-in links, invitations and notifications through:\
{!! $v['mail_provider'] !!}

The provider receives the recipient address and the content of the email and processes them on our behalf (Art. 28 GDPR).
@else
We send sign-in links, invitations and notifications through the operator's mail server. The recipient address and the content of the email are transmitted.
@endif

Parents can optionally set up their own email account for their family. Notifications that members want to receive by email then go through that family's provider. We store its password encrypted. Every member chooses whether to be notified by push, by email or not at all.

## How long we keep data

- Account and family data: until you delete them in the app. A deleted family is removed for good after {{ $graceDays }} days, including all photos.
- Sign-in links: valid for 15 minutes, then deleted automatically together with the email address.
@if ($accessRequests)
- Requests for an invitation: {{ $confirmDays }} days if the email address is not confirmed, otherwise until the decision, then another {{ $requestDays }} days. If you delete your account before that, the request is deleted too.
@endif
- Invitations nobody accepts: deleted automatically after {{ $invitationDays }} days.
- Server logs: {{ $v['log_retention_days'] }} days.
@if ($v['backup_retention_days'])
- Backups: {{ $v['backup_retention_days'] }} days.
@endif

## Export and deletion

Parents can export all of their family's data in the app as a file. Every member can delete their account in the app immediately; parents can delete the whole family.

## Your rights

You have the right to access, rectification, erasure, restriction of processing, data portability and objection (Art. 15 to 21 GDPR). You can withdraw a consent at any time with effect for the future (Art. 7(3) GDPR). To do so, write to {!! $v['email_link'] !!}.

@if ($v['privacy_authority'])
You also have the right to lodge a complaint with a data protection supervisory authority. The authority responsible for us is:\
{!! $v['privacy_authority'] !!}
@else
You also have the right to lodge a complaint with a data protection supervisory authority, in particular in the country where you live.
@endif
@if ($v['privacy_outro'])

{!! $v['privacy_outro'] !!}
@endif
