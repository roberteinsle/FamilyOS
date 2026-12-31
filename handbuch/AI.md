# AI key

FamilyOS works without AI. A family that wants to [read recipes from videos, photos, texts and any web page](Recipes#importing-a-recipe) adds its own key from the provider Anthropic. There is no key for the whole instance, so nobody pays for other families.

## Setting it up (parents)

1. Create an account at [platform.claude.com](https://platform.claude.com), add credit and set a monthly spending limit.
2. Create a key under "API keys".
3. In FamilyOS open **Family**, section **AI key**, paste it and press "Check and save key". The check is free.

"Test key" checks it again, "Remove AI key" deletes it. Children can use the import but never see the key section.

## Cost

The provider bills the family directly by the amount of text read and written. With the default model a recipe costs roughly a few US cents. A family can read 30 recipes a day (`FAMILY_MAX_AI_REQUESTS_PER_DAY`). Operators choose the model with `AI_MODEL`; a smaller one is cheaper and may read handwriting less well.

## Security and privacy

- The key is stored encrypted. Pages, API answers, logs and the export never contain it; parents see its last four characters.
- Only the text, photo or page to be read is sent, never names or other family data.
- Imported content is untrusted: it is passed to the model as marked data, the model has no tools, and the app checks and shortens every field of the answer. A person confirms before anything is saved.
- Description and subtitles of video posts are read with [yt-dlp](https://github.com/yt-dlp/yt-dlp), which is part of the image and runs without the app's settings. Videos are not downloaded.
- Links are fetched by the server over https only and never from internal or private addresses.
