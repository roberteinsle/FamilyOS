<?php

namespace App\Filament\Resources\AccessRequests\Pages;

use App\Filament\Resources\AccessRequests\AccessRequestResource;
use App\Rules\PlainName;
use App\Services\Access\InviterName;
use App\Support\Registration;
use Filament\Actions\Action;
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
            Action::make('inviterName')
                ->label(__('Name in the form'))
                ->color('gray')
                ->modalHeading(__('Name in the form'))
                ->modalSubmitActionLabel(__('Save'))
                ->fillForm(fn (): array => ['name' => app(InviterName::class)->get()])
                ->schema([
                    TextInput::make('name')
                        ->label(__('Your name'))
                        ->helperText(__('The form asks “How do you know …?” with this name. Empty: “How do you know us?”'))
                        ->maxLength(InviterName::MAX)
                        ->rules([new PlainName]),
                ])
                ->action(function (array $data): void {
                    abort_unless(AccessRequestResource::canAccess(), 403);
                    app(InviterName::class)->set($data['name'] ?? null);
                    Notification::make()->success()->title(__('Saved.'))->send();
                }),
        ];
    }
}
