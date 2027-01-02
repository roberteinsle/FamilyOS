# Tasks

Tasks is the first module. The tab "Tasks" (`/tasks`) shows "To do" and, folded away, "Done recently" (the last 7 days, with their number; tap to open). The round "+" button next to the title opens the form for a new task.

The card on the home page shows how many tasks are open and how many of them are overdue, and lists the next five. Tick them off right there: the numbers change at once, and the task stays on the card (crossed out) until the page loads again, so a second tap undoes a mistake. This works offline too.

## The task list

- **Who does it:** every open task shows avatars (initials) of the members it is for; your own avatar is filled and comes first. More than three members show as "+n". A group icon means "for everyone". Done tasks name who they were for and who ticked them off.
- **Search:** finds tasks whose title, note or subtasks contain the words (upper and lower case do not matter).
- **My tasks first:** as long as no person is chosen, "To do" starts with your own tasks (including the tasks for everyone), followed by the tasks of the others. The sort order applies within both groups.
- **One person's tasks:** the row of people above the list shows what one member has to do with a single tap, that is the tasks for them and the tasks for everyone. On a phone the row scrolls sideways. "All" shows the whole family again, "Only tasks for everyone" shows tasks without assignees.
- **Sort:** "Pinned first" (default: pinned tasks, then by due date, tasks without a date last), "Overdue first" (the task that is overdue the longest comes first, then the next due dates), "Latest due date first", "Last added first", "First added first", "A to Z". Tasks without a date always come last when sorting by date.
- Search and filter apply to both lists; the done list is always sorted by when the task was ticked off. "Reset" shows the full list again. With JavaScript the list updates as soon as a choice changes (search: Enter); without it, use "Apply".
- Offline the task page shows the last full list; search, filter and sort need a connection.

## Is it saved?

- **New task:** the form stays open until the server has taken the task. If it refuses (for example because a subtask is longer than 200 characters), the reason appears in the form and everything you typed is still there. A photo over the size limit is reported before anything is sent.
- **Photos:** while they are uploaded, the page shows "Uploading photo 1 of 3" with a progress bar. If the server does not take a photo, the page names the photo and the reason; the task and the other photos are saved.
- **Server trouble:** if the server answers with an error, a red notice says that your last changes are not saved there yet. They stay on the device and are sent again automatically (after 5 seconds, then less often, at most once a minute) or with "Try again now".
- **Refused changes:** if the server refuses a change for good (for example because someone deleted the task meanwhile), the page says so and shows the state of the server again.
- Short confirmations such as "Task added." disappear after a few seconds. Errors stay until you open the next page.

## Rights

| | Parent | Child | Creator |
|---|---|---|---|
| Create a task | yes | yes | – |
| Tick off / reopen any task of the family | yes | yes | yes |
| Change or delete a task, pin it, add or remove subtasks and photos | yes | only their own | yes |
| Tick off / reopen subtasks | yes | yes | yes |

The app asks before it deletes a task or a photo. Without JavaScript the button deletes right away.

## A new task

| Field | What it does |
|---|---|
| Title | Required, up to 200 characters. |
| Due | Optional date. "Today" and "Tomorrow" fill in the date with one tap (device date). The list shows it with the weekday and, behind a comma, how often the task repeats: "due Fri, Jan 1, 2027, every 2 weeks". Overdue tasks say "overdue since" with the date in red. |
| Repeat | "Never" (default), every day, every 2 days, every week, every 2 weeks, every 30 days, or an own number of days up to 365. See [Repeating tasks](#repeating-tasks). |
| For | Tap the members the task is for; "All" selects everyone (tap again to clear). Nobody chosen means "for everyone". |
| Note | Optional, up to 2000 characters. Web addresses (`https://…`) become links that open in a new tab without a referrer; everything else is shown as plain text. |
| Photos | Optional, from the gallery or the camera; up to 10 photos of 10 MB each. The server removes location and camera data (EXIF), turns the photo upright, scales it to at most 2048 px and saves it as WebP. Only members of the family can open them. |
| Subtasks | Optional steps, one per line (up to 50). Every member can tick them off one by one; the list shows "2 of 3 steps". |
| Pin to the top | Pinned open tasks stay at the top of the task list and the home card, in the order they were pinned. The pin button next to a task pins or unpins it later. |

Example: Family Mustermann adds "Pack the swimming bags" for tomorrow, for Max and Moritz, with the pool's timetable link as a note, a photo of what goes into the bag and the steps "Towel", "Swimsuit", "Goggles", pinned to the top.

## Repeating tasks

Ticking off a repeating task creates the next one right away, with the same title, note, members, photos, subtasks (all open again) and pin.

- **Next date:** the next date in the rhythm that is still ahead. A weekly task that starts on a Friday stays on Fridays, even if it was ticked off on Sunday. Dates that were missed completely are skipped, so nothing piles up. Without a due date, the days count from the day it was ticked off.
- **Ticked off by mistake:** reopening the task removes the next one again, unless someone has already changed it.
- **Change or stop:** tap the interval behind the date of the open task (for example "every 2 weeks"), choose something else or "Never" and save (creator or parent). Deleting the open task ends the repetition too.
- Nobody gets a notification for the next task; it just appears in the list.
- Offline, the next task appears once the device is online again.

Example: Family Mustermann changes the sheets every 14 days. Erika ticks the task off, and the next one appears with the date two weeks later.

## Notifications

When someone assigns a task to members, each newly assigned member with an account gets a push notification ("Erika assigned you a task" with the title, in their language). The person who assigns gets none, and a change only notifies members who were added.

When someone other than the creator ticks a task off, the creator gets a push notification on every device where they turned notifications on ("Max finished a task" with the task's title, in the creator's language). Tapping it opens the task page.

- Turn on: the card "Notifications" on the home page, once per device. It disappears once notifications are on, and does not come back if you turned them off on purpose.
- Turn off or on again later: profile menu → **Notifications** → "This device".
- If turning notifications on or off fails, the card says so and offers "Try again now".
- If the browser does not ask for permission, it was already granted for this site. The browser keeps it even when you turn notifications off in the app.
- **iPhone/iPad:** only in the installed app (iOS 16.4 or later). Install it first (Share → "Add to Home Screen"), open it from the home screen, then turn on notifications there.
- **iPhone app from TestFlight or the App Store:** turn them on in its account tab, off in the iPhone settings. Tapping a notification about a task opens that task in the app. If you use both the app and the website on your home screen, turn them on in only one of them, otherwise everything arrives twice.
- Signing out turns notifications off for that device. When the same account signs in again and the browser still allows them, they are turned on again without asking, unless they were turned off under "This device". Another account on the same device is asked first.
- Technically: Web Push with VAPID (`WebPushSender`, keys from the environment), a Laravel notification channel (`WebPushChannel`), sent after the response. The server only sends to the push services of the browsers (Google, Mozilla, Apple, Microsoft). Subscriptions the push service reports as gone are deleted. The iPhone app gets the same messages through Apple directly (`AppPushChannel`, `ApnsSender`).

## In the iPhone app

The first tab shows the tasks with everything the family needs every day: tick off, search, show only one member's tasks, add, edit and delete tasks with date, members, note and steps, and look at photos. Adding or deleting photos and other sort orders are only on the website so far. The app needs a connection; tasks do not keep changes while offline yet.

In the app, swipe the task list to the left or right to move between everybody, you and the other members, or tap a name above the list. "All" starts with what you have to do, followed by the tasks of the others.

Light or dark: the app follows the iPhone. Under "Appearance" in the account tab you can fix it to light or dark on this device.

## Offline

FamilyOS is an installable web app (PWA):

- **Install:** iPhone/iPad: Safari → Share → "Add to Home Screen". Android/Chrome: menu → "Install app".
- The service worker (`public/sw.js`) keeps the last loaded home page, the task page and the app's files on the device. Without a network they open from there.
- Ticking tasks and subtasks off, reopening, creating (with all fields), pinning and deleting work offline. Photos picked offline wait on the device and are uploaded once it is online; photos already on the server are only shown online. The change shows immediately and waits in a queue on the device (IndexedDB). As soon as the device is online again, the queue is sent in order and the list reloads with the server's state. If the server refuses a task that was created offline, its text goes back into the form for a new task; photos have to be chosen again.
- The API is never cached. Signing out deletes the stored list and the queue and opens the public start page; once that page has loaded, no signed-in page is served from the offline copy any more.
- Without JavaScript the page still works with plain forms (online only).

Conflicts are simple: ticking off is first come, first served; the last change to a title, the assignees or the pin wins; a change to a task someone deleted meanwhile is dropped, and the page says so.
