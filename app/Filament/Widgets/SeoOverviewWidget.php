<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SeoSettingsPage;
use App\Services\Seo\SeoSettings;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Short SEO overview on the admin dashboard; every stat links to the SEO page.
 */
class SeoOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return SeoSettingsPage::canAccess();
    }

    protected function getHeading(): ?string
    {
        return __('SEO');
    }

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $seo = app(SeoSettings::class);
        $locales = $seo->locales();
        $url = SeoSettingsPage::getUrl();

        $ownTexts = count(array_filter($locales, fn (string $locale) => $seo->customTitle($locale) !== null || $seo->customDescription($locale) !== null));

        return [
            Stat::make(__('Indexed languages'), count($seo->indexedLocales()).' / '.count($locales))
                ->description(implode(', ', array_map('strtoupper', $seo->indexedLocales())) ?: __('None'))
                ->color(count($seo->indexedLocales()) === 0 ? 'danger' : 'success')
                ->url($url),
            Stat::make(__('Own titles and descriptions'), $ownTexts.' / '.count($locales))
                ->description(__('Other languages use the default.'))
                ->url($url),
            Stat::make(__('Preview image'), $seo->hasCustomOgImage() ? __('Own image') : __('App icon'))
                ->url($url),
            Stat::make('llms.txt', $seo->customLlms() !== null ? __('Own text') : __('Generated'))
                ->description($seo->robotsExtra() !== null ? __('robots.txt has additional rules') : __('robots.txt uses the defaults'))
                ->url($url),
        ];
    }
}
