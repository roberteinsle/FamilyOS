<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\Instance\SetupCheck;
use Filament\Widgets\Widget;

/** Admin dashboard: what is still missing in this instance's configuration. */
class SetupCheckWidget extends Widget
{
    protected static ?int $sort = -2;

    // Cheap checks only: render with the dashboard, not in a second request.
    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /** @var view-string */
    protected string $view = 'filament.widgets.setup-check';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_admin;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['items' => app(SetupCheck::class)->items()];
    }
}
