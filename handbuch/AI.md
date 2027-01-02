# AI key

FamilyOS works without AI. A family that wants to [read recipes from videos, photos, texts and any web page](Recipes#importing-a-recipe) adds its own key from an AI provider: Anthropic (Claude), OpenAI (ChatGPT), Google (Gemini) or OpenRouter, as far as the operator offers them. There is no key for the whole instance, so nobody pays for other families.

## Setting it up (parents)

1. Create an account with one of the providers, add credit and set a monthly spending limit: [platform.claude.com](https://platform.claude.com), [platform.openai.com](https://platform.openai.com), [aistudio.google.com](https://aistudio.google.com) or [openrouter.ai](https://openrouter.ai). A subscription such as ChatGPT Plus or Claude Pro does not include a key.
2. Create an API key there.
3. In FamilyOS open **Family**, section **AI key**, choose the provider, paste the key and press "Check and save key". The check is free.

"Test key" checks it again, "Remove AI key" deletes it. Children can use the import but never see the key section.

## Cost

The provider bills the family directly by the amount of text read and written. With the default model a recipe costs roughly a few US cents. If an imported recipe has no picture, OpenAI, Google and OpenRouter create one for roughly 3 to 5 US cents more; Anthropic has no model for pictures. A family can send 30 requests a day, a picture counts as one (`FAMILY_MAX_AI_REQUESTS_PER_DAY`). A family has one key at a time; saving another one replaces it.

## Providers and models (operators)

| Provider | In `AI_PROVIDERS` | Model setting | Default |
| --- | --- | --- | --- |
| Anthropic | `anthropic` | `AI_MODEL` | `claude-opus-5-6` |
| OpenAI | `openai` | `AI_MODEL_OPENAI` | `gpt-6.2-sol` |
| Google | `google` (off by default when self-hosting) | `AI_MODEL_GOOGLE` | `gemini-4-hydrogen` |
| OpenRouter | `openrouter` | `AI_MODEL_OPENROUTER` | `anthropic/claude-opus-5.6` |

Models for pictures: `AI_IMAGE_MODEL_OPENAI` (`gpt-image-2.6-flare`), `AI_IMAGE_MODEL_GOOGLE` (`gemini-nano-banana-2.1`) and `AI_IMAGE_MODEL_OPENROUTER` (`openai/gpt-image-2.6-flare`, must support its Images API). An empty value switches pictures off for that provider. OpenAI may ask for a verified organization before it creates pictures.

A smaller model is cheaper and may read handwriting less well. An OpenRouter model must support images and structured outputs. If a provider is switched off, keys saved for it are no longer used.

**Google:** its [terms](https://ai.google.dev/gemini-api/terms) exclude apps that people under 18 are likely to use, and allow only paid accounts for users in the EEA, Switzerland and the UK. FamilyOS has accounts for children, so whoever switches Google on or chooses it does so at their own risk.

## Security and privacy

- **The iPhone app asks first.** The first time someone shares something to FamilyOS, the share sheet names the family's provider, says what is sent and asks for permission. Everyone answers for themselves and can change the answer under **Account**. Without permission only pages with recipe data are read. If the family switches to another provider, the app asks again. In the browser the notice stands next to the button that starts the reading.
- The key is stored encrypted. Pages, API answers, logs and the export never contain it; parents see its last four characters.
- Only the text, photo or page to be read is sent, and for a picture the title and ingredients of the recipe, never names or other family data.
- OpenRouter passes requests on to the operator of the model. FamilyOS only allows operators that do not collect the data.
- Imported content is untrusted: it is passed to the model as marked data, the model has no tools, and the app checks and shortens every field of the answer. A person confirms before anything is saved.
- Description and subtitles of video posts are read with [yt-dlp](https://github.com/yt-dlp/yt-dlp), which is part of the image and runs without the app's settings. Videos are not downloaded.
- Links are fetched by the server over https only and never from internal or private addresses.
