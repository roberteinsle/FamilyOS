<?php

namespace App\Filament\Resources\LegalPages;

use App\Filament\Resources\LegalPages\Pages\CreateLegalPage;
use App\Filament\Resources\LegalPages\Pages\EditLegalPage;
use App\Filament\Resources\LegalPages\Pages\ListLegalPages;
use App\Models\LegalPage;
use App\Models\User;
use App\Services\Instance\InstanceService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Imprint, privacy policy and terms of this instance. The operator writes them
 * here, so no operator data is ever in the repository. New pages start from a
 * template with [PLACEHOLDERS] (resources/legal).
 */
class LegalPageResource extends Resource
{
    protected static ?string $model = LegalPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    public static function getModelLabel(): string
    {
        return __('Legal page');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Legal pages');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_admin;
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        $instance = app(InstanceService::class);
        $options = [];
        foreach (InstanceService::LEGAL_TYPES as $type) {
            $options[$type] = $instance->legalLabel($type);
        }

        return $options;
    }

    public static function form(Schema $schema): Schema
    {
        $fillTemplate = function (Get $get, Set $set): void {
            $type = $get('type');
            $locale = $get('locale');
            if (is_string($type) && is_string($locale) && blank($get('content'))) {
                $set('content', app(InstanceService::class)->legalTemplate($type, $locale));
            }
        };

        return $schema->components([
            Select::make('type')
                ->label(__('Page'))
                ->options(self::typeOptions())
                ->required()
                ->in(InstanceService::LEGAL_TYPES)
                ->live()
                ->afterStateUpdated($fillTemplate),
            Select::make('locale')
                ->label(__('Language'))
                ->options((array) config('familyos.locales'))
                ->required()
                ->in(array_keys((array) config('familyos.locales')))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('type', $get('type')))
                ->live()
                ->afterStateUpdated($fillTemplate),
            Textarea::make('content')
                ->label(__('Text (Markdown)'))
                ->helperText(__('Replace every [PLACEHOLDER]. HTML is not allowed.'))
                ->required()
                ->maxLength(50000)
                ->rows(24)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->label(__('Page'))
                    ->formatStateUsing(fn (string $state) => self::typeOptions()[$state] ?? $state),
                TextColumn::make('locale')
                    ->label(__('Language'))
                    ->formatStateUsing(fn (string $state) => config("familyos.locales.{$state}", $state)),
                TextColumn::make('updated_at')
                    ->label(__('Last updated'))
                    ->dateTime(timezone: 'Europe/Berlin'),
            ])
            ->defaultSort('type')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalPages::route('/'),
            'create' => CreateLegalPage::route('/create'),
            'edit' => EditLegalPage::route('/{record}/edit'),
        ];
    }
}
