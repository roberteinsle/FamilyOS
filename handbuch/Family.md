# Family

After the first sign-in you create your family (family name and your first name). You become its first **parent**.

## Members

- **Parents** add and remove members and send invitations.
- **Children** can see the family, create tasks and tick tasks off (see [Tasks](Tasks)).
- Members do not need an account. Small children without a phone are just a name; parents tick off tasks for them.
- A family always keeps at least one parent with an account. Nobody can remove themselves.
- Removing a member keeps their account; it only leaves the family. The app asks before it removes anyone.

## Profile pictures

Every member can have a profile picture. It replaces the initial at the top right, on the family page and wherever a task shows who has to do it.

- **Your own:** profile menu at the top right → **Profile picture**.
- **Parents** can also set or remove the picture of every other member, for example small children without an account: tap the round picture on the family page.
- JPEG, PNG or WebP up to 10 MB. The photo is cropped to a square (centred; a third from the top in portrait photos), scaled to at most 512 px and saved without location and camera data. The page shows the crop before you save.
- Only members of the family can open the picture. It is deleted when you replace or remove it, when the member leaves the family, when the account is deleted and together with the family.

## Invitations

A parent can invite an email address into any member without an account. The invitation link is valid for 7 days. Opening it shows the family; pressing "Accept invitation" sends a sign-in link to the invited address. Signing in with it links the account to the member – even while registration is closed. An account that already belongs to a family cannot join a second one. Invitations nobody accepts in time are deleted automatically.

To invite a **child**, the parent confirms being a parent or guardian and agreeing to the account. The time of that consent is stored with the invitation and part of the export. Children without an account need no consent step; they are only a name in the family.

An address can be invited three times a day, and the instance has a daily limit for all invitations together. Family and member names appear in the invitation, so they cannot contain web or email addresses.

## Your data: export and deletion

Everyone finds **Your data** in the profile menu at the top right.

- **Export (parents):** downloads everything the family stored as one JSON file: the family, its members (with the email address of each account), invitations, the family mail account (server and sender only), everyone's notification settings and the data of every module (for example all tasks). Never included: passkeys, sign-in or invitation tokens, push keys, mail username and password, the AI key.
- **Delete family (parents):** type the family name to confirm. The family is deleted for good after **30 days**; until then every member sees the date and any parent can press "Keep the family". Deleting removes members, invitations and the data of every module. Accounts stay; their owners can delete them or start a new family.
- **Delete account (everyone):** type your email address to confirm. The account, the profile picture, its passkeys, push subscriptions and app tokens are deleted right away. The name stays in the family as a member without an account. The last parent with an account cannot leave others behind: make someone else a parent or delete the family. If nobody else in the family has an account, the family is deleted together with the account.

`/delete-account` is a public page that explains these steps; it is the deletion URL for the app stores.

The same actions exist in the API: `GET /api/family/export`, `POST`/`DELETE /api/family/deletion`, `DELETE /api/me` (see [API](API)).

## Email notifications (optional)

By default family notifications (a task was ticked off, a task was assigned to you) arrive as push notifications. A family can additionally send them by email through **its own mail account**:

- A **parent** enters the SMTP account on the family page under "Email notifications": server, port (587 with STARTTLS or 465 with SSL/TLS), user name, password, sender address and name, and how many mails per day at most (default 50). "Send test email to me" checks it.
- The password is stored encrypted. It is never shown again, not sent to the apps, not logged and not part of the export; leave the field empty to keep it.
- The server must be a public mail server; addresses in private networks are refused. FamilyOS only sends over an encrypted connection.
- If sending fails, the parents see it on the family page. The action itself (for example ticking off) is never undone.
- **Every member** chooses under **Notifications** in the profile menu, per type: push, email, both or off. Without a family mail account, "email" falls back to push.
- Sign-in links and invitations never go through the family account; they always use the instance's own mail.
