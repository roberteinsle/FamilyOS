# SEO settings

Admins find **SEO** in the navigation of the admin area (`/verwaltung/seo`). The page controls how the public landing page appears in search engines, link previews and AI assistants. Every field is optional: whatever stays empty uses the default from the code, so a fresh instance needs no setup.

The dashboard of the admin area shows a short SEO overview (indexed languages, own texts, preview image, llms.txt and robots.txt); each tile opens this page.

## Landing page per language

One tab per UI language (English, German, French, Spanish):

- **Meta title**: the whole `<title>` of the landing page in that language, also used as `og:title`. Default: "Share the mental load: free family task app · <app name>", translated. Up to 120 characters; search engines show about 60.
- **Meta description**: `<meta name="description">`, `og:description` and the description in the structured data. Up to 320 characters; search engines show about 160.

Below the fields a preview shows how the result might look in a search engine.

## Preview image

The Open Graph image appears when someone shares the landing page in a messenger or social network. PNG, JPG or WebP, at most 2 MB, ideally 1200 × 630 pixels. It is stored privately in `storage/app/private/seo/` (keep `storage` on a volume) and served at `/og-image`. Without an upload the landing page uses the built-in image `public/images/link-preview.png` (1200 × 630). It contains no text, so it fits every language and every `APP_NAME`. Its source is `resources/brand/link-preview.svg`, rendered by `scripts/build-social-preview.sh`. The repository's social preview on GitHub is a separate image with English text (`public/images/social-preview.png`).

## Sitemap

The landing page has one URL per language: `/en`, `/de`, `/fr`, `/es`. `/` sends each visitor to their language and is announced as `hreflang="x-default"` while English is indexed.

Choose which language versions of the landing page search engines may index. A language that is turned off:

- disappears from `sitemap.xml`, from the `hreflang` links and from the links in the generated `llms.txt`,
- gets `<meta name="robots" content="noindex, nofollow">` and no canonical link.

The landing page is the only public page. Admin area, `/admin`, API, sign-in links, invitations, account pages and the page of every active module are **always** excluded; the page lists them and no setting can change that. On top, every response outside the landing page and the crawler files carries `X-Robots-Tag: noindex, nofollow`.

## robots.txt

The rules for the protected areas always come first. Below them you can add your own rules, for example to keep a certain crawler out:

```
User-agent: ExampleBot
Disallow: /
```

Allowed are comments (`#`) and the directives `User-agent`, `Allow`, `Disallow`, `Crawl-delay` and `Sitemap`. An `Allow` rule may not open a protected area and may not contain wildcards (`*`); such input is rejected when saving.

## llms.txt

`/llms.txt` is a Markdown summary for AI assistants ([llmstxt.org](https://llmstxt.org)). By default it is generated in English from the active and planned modules, the frequently asked questions and the links to the legal pages. Enter your own text to replace it; empty the field to go back to the generated version.

## Questions and structured data

The landing page answers frequently asked questions (mental load, who the app is for, price, devices, offline use, children, data, sign-in, self-hosting, and how to get an invitation while people can request one) in every language. The structured data (JSON-LD) describes the website (`WebSite`), the app (`SoftwareApplication`) and these questions (`FAQPage`). It only repeats what the page shows; there are no ratings or other claims. The texts come from the code (`App\Support\LandingFaq`) and are the same on the page, in the structured data and in `llms.txt`.

## Site verification

Search engine tools such as [Google Search Console](https://search.google.com/search-console) and [Bing Webmaster Tools](https://www.bing.com/webmasters) ask you to prove that you run the site. Choose the "HTML tag" or "meta tag" method there and copy what it shows into the matching field:

- **Google Search Console** → `<meta name="google-site-verification" content="…">`
- **Bing Webmaster Tools** → `<meta name="msvalidate.01" content="…">`

You can paste either the code from `content="…"` or the whole tag; only the code is stored. Codes may contain letters, digits, `-` and `_` only, and a tag of the other search engine is rejected. After saving, the tag is in the `<head>` of the landing page in every language (`/en`, `/de`, `/fr`, `/es`); `/` redirects there, so you can verify the bare domain. Then confirm in the search engine tool. Empty the field to remove the tag again (only after the search engine no longer needs it, or the verification is lost).

## For developers

- Settings live in the `settings` table under the key `seo` and are read and written only through `App\Services\Seo\SeoSettings` (cached, validated, defaults included).
- The admin page is `App\Filament\Pages\SeoSettingsPage`, the dashboard tile `App\Filament\Widgets\SeoOverviewWidget`.
- New modules need nothing extra: their page is excluded automatically through the module registry.
