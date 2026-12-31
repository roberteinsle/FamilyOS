<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Seo\SeoSettings;
use App\Support\LandingPage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/**
 * SEO of the public landing page: meta title and description per language,
 * Open Graph image, which languages are indexed (sitemap), additional
 * robots.txt rules, an own llms.txt and site verification tags for search
 * engines. Admins only. All logic lives in
 * SeoSettings; empty fields fall back to the defaults from the code.
 *
 * @property-read Schema $form
 */
class SeoSettingsPage extends Page
{
    protected static ?string $slug = 'seo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?int $navigationSort = 10;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_admin;
    }

    public static function getNavigationLabel(): string
    {
        return __('SEO');
    }

    public function getTitle(): string
    {
        return __('SEO settings');
    }

    public function mount(): void
    {
        $this->form->fill(app(SeoSettings::class)->formState());
    }

    public function form(Schema $schema): Schema
    {
        $seo = app(SeoSettings::class);
        $locales = (array) config('familyos.locales');
        $urls = LandingPage::urls();

        $tabs = [];
        foreach ($locales as $locale => $language) {
            $tabs[] = Tab::make((string) $language)
                ->key('locale-'.$locale)
                ->schema([
                    TextInput::make("titles.{$locale}")
                        ->label(__('Meta title'))
                        ->placeholder($seo->defaultTitle($locale))
                        ->maxLength(SeoSettings::TITLE_MAX)
                        ->helperText(__('Leave empty for the default. Search engines show about 60 characters.'))
                        ->live(onBlur: true),
                    Textarea::make("descriptions.{$locale}")
                        ->label(__('Meta description'))
                        ->placeholder($seo->defaultDescription($locale))
                        ->maxLength(SeoSettings::DESCRIPTION_MAX)
                        ->rows(3)
                        ->helperText(__('Leave empty for the default. Search engines show about 160 characters.'))
                        ->live(onBlur: true),
                    View::make('filament.seo.snippet-preview')
                        ->viewData(fn (Get $get): array => [
                            'title' => filled($get("titles.{$locale}")) ? (string) $get("titles.{$locale}") : $seo->defaultTitle($locale),
                            'description' => filled($get("descriptions.{$locale}")) ? (string) $get("descriptions.{$locale}") : $seo->defaultDescription($locale),
                            'url' => $urls[$locale] ?? url('/'),
                            'indexed' => in_array($locale, (array) $get('indexed_locales'), true),
                        ]),
                ]);
        }

        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('Landing page per language'))
                    ->description(__('Title and description for search results and link previews.'))
                    ->schema([Tabs::make('languages')->tabs($tabs)]),

                Section::make(__('Preview image'))
                    ->description(__('Shown when the landing page is shared in messengers and social networks.'))
                    ->schema([
                        FileUpload::make('og_image')
                            ->label(__('Open Graph image'))
                            ->image()
                            ->disk(SeoSettings::OG_DISK)
                            ->directory(SeoSettings::OG_DIRECTORY)
                            ->visibility('private')
                            ->acceptedFileTypes(SeoSettings::OG_MIME_TYPES)
                            ->maxSize(SeoSettings::OG_MAX_KB)
                            ->helperText(__('PNG, JPG or WebP, at most 2 MB, ideally 1200 × 630 pixels. Empty: the built-in image without text.')),
                    ]),

                Section::make(__('Sitemap'))
                    ->description(__('Only the landing page is public. Choose which language versions search engines may index.'))
                    ->schema([
                        CheckboxList::make('indexed_locales')
                            ->label(__('Indexed languages'))
                            ->options(collect($locales)->mapWithKeys(fn ($language, $locale) => [$locale => $language.' – '.($urls[$locale] ?? url('/'))])->all())
                            ->live(),
                        View::make('filament.seo.protected-paths')
                            ->viewData(['paths' => $seo->protectedPaths()]),
                    ]),

                Section::make('robots.txt')
                    ->description(__('The rules for the protected areas always come first. Add your own rules below, for example to block certain crawlers.'))
                    ->schema([
                        Textarea::make('robots_extra')
                            ->label(__('Additional rules'))
                            ->placeholder("User-agent: ExampleBot\nDisallow: /")
                            ->rows(5)
                            ->maxLength(SeoSettings::ROBOTS_MAX)
                            ->rules([
                                fn () => function (string $attribute, mixed $value, \Closure $fail) use ($seo): void {
                                    if (($error = $seo->robotsRulesError(is_string($value) ? $value : null)) !== null) {
                                        $fail($error);
                                    }
                                },
                            ]),
                    ]),

                Section::make(__('Site verification'))
                    ->description(__('Proves to search engine tools that you run this site. The meta tag is added to the landing page in every language.'))
                    ->columns(2)
                    ->schema(collect([
                        'google' => [__('Google Search Console'), 'abcDEF123_ghi-456'],
                        'bing' => [__('Bing Webmaster Tools'), '0123456789ABCDEF0123456789ABCDEF'],
                    ])->map(fn (array $field, string $service) => TextInput::make("verification.{$service}")
                        ->label($field[0])
                        ->placeholder($field[1])
                        ->helperText(__('Paste the code from content="…" or the whole meta tag (:name).', ['name' => SeoSettings::VERIFICATION_SERVICES[$service]]))
                        ->maxLength(500)
                        ->rules([
                            fn () => function (string $attribute, mixed $value, \Closure $fail) use ($service): void {
                                if (SeoSettings::normalizeVerification($service, $value) === null) {
                                    $fail(__('Enter the code from the meta tag (letters, digits, - and _) or the whole tag.'));
                                }
                            },
                        ]))->values()->all()),

                Section::make('llms.txt')
                    ->description(__('Summary of the app for AI assistants. Empty: generated from the active modules.'))
                    ->schema([
                        Textarea::make('llms')
                            ->label(__('Own llms.txt'))
                            ->rows(10)
                            ->maxLength(SeoSettings::LLMS_MAX),
                    ]),

                View::make('filament.seo.live-files')
                    ->viewData([
                        'files' => [
                            'robots.txt' => route('seo.robots'),
                            'sitemap.xml' => route('seo.sitemap'),
                            'llms.txt' => route('seo.llms'),
                        ],
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('Save'))
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();

        try {
            app(SeoSettings::class)->update($state);
        } catch (ValidationException $e) {
            // The service validates too (API-first); its keys live under the form's state path.
            throw ValidationException::withMessages(
                collect($e->errors())->mapWithKeys(fn (array $messages, string $key) => ['data.'.$key => $messages])->all(),
            );
        }

        $this->form->fill(app(SeoSettings::class)->formState());

        Notification::make()->success()->title(__('SEO settings saved.'))->send();
    }
}
