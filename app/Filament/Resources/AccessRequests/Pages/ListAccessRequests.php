<?php

namespace App\Filament\Resources\AccessRequests\Pages;

use App\Filament\Resources\AccessRequests\AccessRequestResource;
use App\Rules\PlainName;
use App\Services\Access\RegistrationSettings;
use App\Support\Registration;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAccessRequests extends ListRecords
{
    protected static string $resource = AccessRequestResource::class;

    public function getSubheading(): ?string
    {
        return match (Registration::mode()) {
            Registration::OPEN => __('Registration is open (REGISTRATION_MODE=open): everyone can create an account without a request.'),
            Registration::CLOSED => __('Requests are turned off (REGISTRATION_MODE=closed): only families can invite people.'),
            default => null,
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label(__('Form and guide'))
                ->color('gray')
                ->modalHeading(__('Form and guide'))
                ->modalSubmitActionLabel(__('Save'))
                ->fillForm(fn (): array => app(RegistrationSettings::class)->values())
                ->schema([
                    TextInput::make('inviter_name')
                        ->label(__('Your name'))
                        ->helperText(__('The form asks “How do you know …?” with this name. Empty: “How do you know us?”'))
                        ->maxLength(RegistrationSettings::NAME_MAX)
                        ->rules([new PlainName]),
                    TextInput::make('inviter_full_name')
                        ->label(__('Your full name'))
                        ->helperText(__('After confirming their address, people read by email that they get the link as soon as this person has approved the invitation. Empty: the name above.'))
                        ->maxLength(RegistrationSettings::NAME_MAX)
                        ->rules([new PlainName]),
                    TextInput::make('guide_url')
                        ->label(__('Own guide to setting up a server'))
                        ->helperText(__('Optional https:// address. The landing page links it under “Host it yourself”, next to the handbook.'))
                        ->rules(['url:https'])
                        ->maxLength(RegistrationSettings::URL_MAX),
                    Select::make('guide_locale')
                        ->label(__('Language of this guide'))
                        ->helperText(__('Only visitors with this language see the link.'))
                        ->options((array) config('familyos.locales'))
                        ->placeholder(__('All languages')),
                ])
                ->action(function (array $data): void {
                    abort_unless(AccessRequestResource::canAccess(), 403);
                    app(RegistrationSettings::class)->update($data);
                    Notification::make()->success()->title(__('Saved.'))->send();
                }),
        ];
    }
}
