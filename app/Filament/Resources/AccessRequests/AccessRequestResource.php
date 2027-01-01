<?php

namespace App\Filament\Resources\AccessRequests;

use App\Filament\Resources\AccessRequests\Pages\ListAccessRequests;
use App\Models\AccessRequest;
use App\Models\User;
use App\Services\Access\AccessRequestService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Requests for an invitation: an admin sends one or declines. Admins only;
 * requests are never created or edited here, all logic lives in AccessRequestService.
 */
class AccessRequestResource extends Resource
{
    protected static ?string $model = AccessRequest::class;

    protected static ?string $slug = 'access-requests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static ?int $navigationSort = 5;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_admin;
    }

    public static function canViewAny(): bool
    {
        return self::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('Requests');
    }

    public static function getModelLabel(): string
    {
        return __('Request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Requests for an invitation');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = app(AccessRequestService::class)->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /** @return Builder<AccessRequest> */
    public static function getEloquentQuery(): Builder
    {
        return app(AccessRequestService::class)->confirmed();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            // Waiting requests first.
            ->modifyQueryUsing(fn (Builder $query) => $query->orderByRaw('decided_at is not null')->orderByDesc('created_at'))
            ->columns([
                TextColumn::make('first_name')
                    ->label(__('Name'))
                    ->formatStateUsing(fn (AccessRequest $record): string => $record->fullName())
                    ->description(fn (AccessRequest $record): string => $record->email)
                    ->searchable(['first_name', 'last_name', 'email']),
                TextColumn::make('message')->label(__('Answer'))->wrap()->description(fn (AccessRequest $record): ?string => $record->phone),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->state(fn (AccessRequest $record): string => $record->status())
                    ->formatStateUsing(fn (string $state): string => self::statusLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        AccessRequest::STATUS_NEW => 'warning',
                        AccessRequest::STATUS_JOINED => 'success',
                        AccessRequest::STATUS_INVITED => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label(__('Received'))->dateTime('d.m.Y', 'Europe/Berlin'),
            ])
            ->recordActions([
                Action::make('invite')
                    ->label(fn (AccessRequest $record): string => in_array($record->status(), [AccessRequest::STATUS_INVITED, AccessRequest::STATUS_EXPIRED], true) ? __('Send again') : __('Send invitation'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (AccessRequest $record): bool => $record->status() !== AccessRequest::STATUS_JOINED)
                    ->requiresConfirmation()
                    ->modalHeading(fn (AccessRequest $record): string => __('Send invitation to :name?', ['name' => $record->fullName()]))
                    ->modalDescription(fn (AccessRequest $record): string => __('The link goes to :email, works once and is valid for :days days.', ['email' => $record->email, 'days' => (int) config('familyos.invitation_ttl_days')]))
                    ->modalSubmitActionLabel(__('Send invitation'))
                    ->action(fn (AccessRequest $record) => self::invite($record)),
                Action::make('decline')
                    ->label(__('Decline'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (AccessRequest $record): bool => ! in_array($record->status(), [AccessRequest::STATUS_JOINED, AccessRequest::STATUS_DECLINED], true))
                    ->requiresConfirmation()
                    ->modalHeading(fn (AccessRequest $record): string => __('Decline the request of :name?', ['name' => $record->fullName()]))
                    ->modalDescription(__('The person is not told. An invitation already sent stops working. The request is deleted after :days days.', ['days' => AccessRequestService::KEEP_DAYS]))
                    ->modalSubmitActionLabel(__('Decline'))
                    ->action(function (AccessRequest $record): void {
                        abort_unless(self::canAccess(), 403);
                        app(AccessRequestService::class)->decline($record);
                        Notification::make()->success()->title(__('Request declined.'))->send();
                    }),
                Action::make('delete')
                    ->label(__('Delete request'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip(__('Delete request'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (AccessRequest $record): string => __('Delete the request of :name?', ['name' => $record->fullName()]))
                    ->modalDescription(fn (AccessRequest $record): string => $record->status() === AccessRequest::STATUS_JOINED
                        ? __('The details of the request are deleted. The account stays.')
                        : __('The details are deleted and an invitation already sent stops working. :email can ask again right away.', ['email' => $record->email]))
                    ->modalSubmitActionLabel(__('Delete request'))
                    ->action(function (AccessRequest $record): void {
                        abort_unless(self::canAccess(), 403);
                        app(AccessRequestService::class)->delete($record);
                        Notification::make()->success()->title(__('Request deleted.'))->send();
                    }),
            ])
            ->emptyStateHeading(__('No requests yet'))
            ->emptyStateDescription(__('When someone asks for an invitation on the landing page and confirms their email address, the request appears here and you get an email.'));
    }

    public static function getPages(): array
    {
        return ['index' => ListAccessRequests::route('/')];
    }

    private static function invite(AccessRequest $record): void
    {
        abort_unless(self::canAccess(), 403);

        try {
            app(AccessRequestService::class)->invite($record);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__('Invitation sent.'))->send();
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            AccessRequest::STATUS_NEW => __('New'),
            AccessRequest::STATUS_INVITED => __('Invited'),
            AccessRequest::STATUS_EXPIRED => __('Invitation expired'),
            AccessRequest::STATUS_DECLINED => __('Declined'),
            default => __('Has an account'),
        };
    }
}
