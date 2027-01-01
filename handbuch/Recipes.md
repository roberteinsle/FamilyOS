# Recipes

The tab "Recipes" (`/recipes`) is the family's recipe collection. The round "+" button next to the title adds a recipe. Every member of the family sees every recipe; nobody else does.

## Adding a recipe

Only the title is required. A photo of a handwritten recipe is a fine start; ingredients and steps can follow later.

| Field | What it does |
|---|---|
| Title | Up to 200 characters |
| Photo | One per recipe (JPEG, PNG or WebP, up to 10 MB). Location and camera data are removed. A new photo replaces the old one. |
| Link | To the video or website the recipe comes from, e.g. TikTok, Instagram or Facebook. Text around a shared link is dropped. The recipe shows it as "Open the original". Only the import below opens links. |
| Ingredients | One per line, typed or pasted, e.g. `500 g potatoes`, `1 1/2 tsp salt`, `1 onion (chopped)`. The app recognises amount and unit in English, German, French and Spanish; text in brackets at the end becomes a note. Ranges such as `2-3 eggs` or `1–2 slices cheese` work too. A line without a clear amount (`salt`) stays as it is. Up to 100. |
| Preparation | One step per line. Pasted numbering ("1.", "2)") is dropped, the app numbers the steps itself. Up to 100. |
| Category | Main course, starter, soup, salad, side dish, dessert, bread and baking, snack, drink or other |
| Portions, minutes | Portions 1–100 (4 by default); the time is optional |
| Tags | Up to 10, separated by commas, always in lower case |
| Note | Text up to 2000 characters; links become clickable |

## Importing a recipe

"Import from a link, photo or text" (`/recipes/import`) fills the form for you. Nothing is saved until you have checked it and pressed "Save recipe".

| Source | Needs an AI key? |
|---|---|
| Link to a recipe website that describes its recipe for search engines (most large ones do) | no |
| Public video on TikTok, Instagram or Facebook, also the short link of the share menu | yes |
| Any other link, e.g. a blog | yes |
| Photo of a cookbook page, a handwritten card or a screenshot | yes |
| Pasted text, e.g. the description of a video | yes |

- Reading takes up to a minute. You can close the page; the recipe then waits under "Not saved yet" for the member who started it and is deleted after 14 days.
- For a video the app reads its description and, where the platform offers them, its subtitles. It does not watch the pictures. If the recipe only appears on screen, take a screenshot and import that as a photo. Private posts and posts that need a sign-in cannot be read; paste their description as text.
- The preview picture of the video, or the picture of the recipe on the page, becomes the recipe photo. You see it in the form and can remove or replace it before saving. If there is none, the AI creates one, provided the family's provider can (OpenAI, Google or OpenRouter, not Anthropic). Such pictures are labelled "Picture created by AI".
- The AI writes the recipe in your app language and keeps the original amounts. It can misread handwriting: compare amounts with the original.
- The photo used for reading is not kept. Add it to the recipe if you want it there.

- Shared from the iPhone app? It tells you when the recipe is ready to check, or that it could not be read, if you turned notifications on there (account tab). Tapping the notification opens the draft.

How a family sets up its key: [AI key](AI).

## Finding a recipe

- **Search** looks at title, ingredients, tags and note. With several words, all of them have to appear.
- **Category buttons** show all recipes of one category. Only categories that contain a recipe appear.
- **Filter** by tag, **sort** by newest, best rated or A to Z. Tapping a tag on a recipe shows all recipes with it.
- **Back to the recipes** at the top of a recipe returns to the list with the same search, filter and place. On larger screens the path at the top does the same.
- Opened recipes and the last full list stay readable without a connection. Adding, changing and rating need one.

## To the shopping list

Every ingredient has a box. "Add to shopping list" puts all ticked ones on the [shopping list](Shopping.md) with one tap; untick what you already have at home. Salt, pepper and the like start unticked. Needs a connection.

## Rating

Every member gives one to five stars; the list and the recipe show the average. Tapping your chosen star again removes your rating.

## Rights

| | Parent | Child | Creator |
|---|---|---|---|
| See, search, print and rate all recipes of the family | yes | yes | yes |
| Add a recipe | yes | yes | – |
| Change or delete a recipe and its photo | yes | only their own | yes |

The app asks before it deletes a recipe. "Print" prints only the recipe, without navigation.

Recipes are part of the [family export](Family.md#your-data-export-and-deletion) (without photo files) and are deleted with the family.
