<?php

namespace App\Filament\Pages;

use App\Models\LegalPage;
use App\Models\User;
use App\Services\Instance\InstanceService;
use App\Services\Instance\LegalSettings;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/**
 * Imprint, privacy policy and terms of use: the operator fills in their details
 * once, and the pages are generated from templates in every UI language
 * (LegalSettings::generate). Admins only. Nothing of it is in the repository.
 *
 * @property-read Schema $form
 */
class LegalSettingsPage extends Page
{
    protected static ?string $slug = 'legal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 20;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_admin;
    }

    public static function getNavigationLabel(): string
    {
        return __('Legal');
    }

    public function getTitle(): string
    {
        return __('Imprint and privacy policy');
    }

    public function mount(): void
    {
        $this->form->fill(app(LegalSettings::class)->values());
    }

    public function form(Schema $schema): Schema
    {
        $text = LegalSettings::TEXT_MAX;
        $block = LegalSettings::BLOCK_MAX;
        $custom = LegalSettings::CUSTOM_MAX;

        return $schema
            ->statePath('data')
            ->components([
                Callout::make(__('No legal advice'))
                    ->description(__('The templates are a starting point and do not replace legal advice. Check the generated pages before other families sign up, especially if you add services the templates do not know.'))
                    ->warning(),

                Section::make(__('Operator'))
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('name')
                                ->label(__('Name or company with legal form'))
                                ->required()
                                ->maxLength($text),
                            TextInput::make('represented_by')
                                ->label(__('Represented by'))
                                ->helperText(__('For companies: managing directors or board'))
                                ->maxLength($text),
                            TextInput::make('street')
                                ->label(__('Street and number'))
                                ->required()
                                ->maxLength($text),
                            TextInput::make('postcode_city')
                                ->label(__('Postcode and city'))
                                ->required()
                                ->maxLength($text),
                            TextInput::make('country')
                                ->label(__('Country'))
                                ->helperText(__('Optional, e.g. if based outside Germany'))
                                ->maxLength($text),
                            TextInput::make('email')
                                ->label(__('Email'))
                                ->email()
                                ->required()
                                ->maxLength($text),
                            TextInput::make('phone')
                                ->label(__('Phone'))
                                ->tel()
                                ->maxLength(50)
                                ->regex('/^[0-9+()\/ .-]*$/'),
                            TextInput::make('vat_id')
                                ->label(__('VAT ID'))
                                ->maxLength(50),
                            TextInput::make('register_court')
                                ->label(__('Register court'))
                                ->maxLength($text),
                            TextInput::make('register_number')
                                ->label(__('Register number'))
                                ->maxLength(100),
                        ]),
                        Textarea::make('responsible_mstv')
                            ->label(__('Responsible according to § 18(2) MStV'))
                            ->helperText(__('Name and address. Only needed for journalistic or editorial content; empty = left out.'))
                            ->rows(2)
                            ->maxLength($block),
                        Textarea::make('supervisory_authority')
                            ->label(__('Supervisory authority'))
                            ->helperText(__('Only for activities that need a licence'))
                            ->rows(2)
                            ->maxLength($block),
                        Textarea::make('professional_info')
                            ->label(__('Professional regulations'))
                            ->helperText(__('E.g. chamber, professional title, regulations (lawyers, doctors, architects …)'))
                            ->rows(2)
                            ->maxLength($block),
                        Toggle::make('consumer_arbitration')
                            ->label(__('We take part in consumer arbitration proceedings'))
                            ->live(),
                        Textarea::make('arbitration_body')
                            ->label(__('Consumer arbitration board'))
                            ->helperText(__('Name, address and website of the competent board'))
                            ->rows(2)
                            ->maxLength($block)
                            ->visible(fn (Get $get): bool => (bool) $get('consumer_arbitration')),
                    ]),

                Section::make(__('Privacy'))
                    ->schema([
                        Textarea::make('hosting_provider')
                            ->label(__('Hosting provider'))
                            ->helperText(__('Name and address of the provider where the server is located'))
                            ->rows(2)
                            ->maxLength($block),
                        Textarea::make('mail_provider')
                            ->label(__('Email provider'))
                            ->helperText(__('Provider that sends sign-in links and invitations, e.g. Amazon Web Services EMEA SARL (Amazon SES, region EU Frankfurt). Empty: the operator\'s own mail server.'))
                            ->rows(2)
                            ->maxLength($block),
                        Textarea::make('cdn_provider')
                            ->label(__('Upstream service (CDN, protection)'))
                            ->helperText(__('E.g. Cloudflare, if all requests pass through it. Empty: none.'))
                            ->rows(2)
                            ->maxLength($block),
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('log_retention_days')
                                ->label(__('Server logs are deleted after (days)'))
                                ->integer()
                                ->minValue(1)
                                ->maxValue(3650)
                                ->required(),
                            TextInput::make('backup_retention_days')
                                ->label(__('Backups are deleted after (days)'))
                                ->helperText(__('Empty: not mentioned'))
                                ->integer()
                                ->minValue(1)
                                ->maxValue(3650),
                        ]),
                        Textarea::make('dpo')
                            ->label(__('Data protection officer'))
                            ->helperText(__('Name and contact, if appointed'))
                            ->rows(2)
                            ->maxLength($block),
                        Textarea::make('privacy_authority')
                            ->label(__('Data protection supervisory authority'))
                            ->helperText(__('Authority responsible for you. Empty: a general note on the right to complain.'))
                            ->rows(2)
                            ->maxLength($block),
                    ]),

                Section::make(__('Own text'))
                    ->description(__('Added to the start or the end of the page when it is generated, in every language as written here: at the start before the first heading, at the end of the imprint after the required details, in the privacy policy at the very end. Markdown: headings with ##, lists, links, **bold**. Visible after "Save" and "Regenerate …".'))
                    ->schema([
                        Textarea::make('imprint_intro')
                            ->label(__('Text at the start of the imprint'))
                            ->helperText(__('E.g. a short introduction or a note on the organisation.'))
                            ->rows(4)
                            ->maxLength($custom),
                        Textarea::make('imprint_outro')
                            ->label(__('Text at the end of the imprint'))
                            ->helperText(__('E.g. image credits or notes on the project.'))
                            ->rows(4)
                            ->maxLength($custom),
                        Textarea::make('privacy_intro')
                            ->label(__('Text at the start of the privacy policy'))
                            ->helperText(__('E.g. an introduction to what the page is about.'))
                            ->rows(4)
                            ->maxLength($custom),
                        Textarea::make('privacy_outro')
                            ->label(__('Text at the end of the privacy policy'))
                            ->helperText(__('E.g. further services or processing the template does not know.'))
                            ->rows(4)
                            ->maxLength($custom),
                    ]),

                View::make('filament.legal.status')
                    ->viewData(fn (): array => ['pages' => $this->pageStatus()]),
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
                        Action::make('generateImprint')
                            ->label(__('Regenerate imprint'))
                            ->color('gray')
                            ->action(fn () => $this->generate('imprint')),
                        Action::make('generatePrivacy')
                            ->label(__('Regenerate privacy policy'))
                            ->color('gray')
                            ->action(fn () => $this->generate('privacy')),
                        Action::make('generateTerms')
                            ->label(__('Regenerate terms of use'))
                            ->color('gray')
                            ->action(fn () => $this->generate('terms')),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $this->persist();

        Notification::make()->success()->title(__('Saved.'))->send();
    }

    /** Saves the details, then writes the page of this type in every language. */
    public function generate(string $type): void
    {
        $this->persist();

        $locales = app(LegalSettings::class)->generate($type);

        Notification::make()->success()
            ->title(__(':page generated in :count languages.', [
                'page' => app(InstanceService::class)->legalLabel($type),
                'count' => count($locales),
            ]))
            ->send();
    }

    private function persist(): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();

        try {
            app(LegalSettings::class)->update($state);
        } catch (ValidationException $e) {
            // The service validates too (API-first); its keys live under the form's state path.
            throw ValidationException::withMessages(
                collect($e->errors())->mapWithKeys(fn (array $messages, string $key) => ['data.'.$key => $messages])->all(),
            );
        }

        $this->form->fill(app(LegalSettings::class)->values());
    }

    /**
     * Which pages exist, in how many languages and since when.
     *
     * @return list<array{label: string, url: string, locales: list<string>, updated_at: ?string}>
     */
    private function pageStatus(): array
    {
        $instance = app(InstanceService::class);
        $stored = LegalPage::query()->get()->groupBy('type');
        $status = [];
        foreach (InstanceService::LEGAL_TYPES as $type) {
            $pages = $stored->get($type);
            $updated = $pages?->max('updated_at');
            $status[] = [
                'label' => $instance->legalLabel($type),
                'url' => route('legal.show', ['locale' => app()->getLocale(), 'type' => $type]),
                'locales' => $pages ? $pages->pluck('locale')->map(fn ($locale) => (string) $locale)->sort()->values()->all() : [],
                'updated_at' => $updated instanceof CarbonInterface ? $updated->timezone('Europe/Berlin')->isoFormat('LLL') : null,
            ];
        }

        return $status;
    }
}
