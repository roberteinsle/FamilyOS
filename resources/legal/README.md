# Legal page templates

Blade templates that `App\Services\Instance\LegalSettings::generate()` turns into the
imprint, privacy policy and terms of use of an instance, one file per page and language
(`{type}/{locale}.blade.php`). The operator fills in the details once under
**Legal** in the admin area; nothing of it is ever stored in this repository.

- Output is Markdown. The details arrive escaped in `$v` and are printed with `{!! !!}`;
  raw HTML is escaped again when the page is shown.
- Lines that hold only a Blade directive disappear, so optional parts sit on their own lines.
- Every template needs the same structure in all languages. `tests/Feature/Instance/LegalSettingsTest.php`
  checks that every type exists in every UI language.
- The templates are a starting point and not legal advice.
