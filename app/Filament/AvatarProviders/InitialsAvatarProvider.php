<?php

namespace App\Filament\AvatarProviders;

use App\Support\Brand;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Default avatars for the admin panel as an inline SVG with the initials.
 * Filament's default asks ui-avatars.com, which the CSP blocks and which would
 * send names to a third party; this one never leaves the server.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        return self::dataUri(Filament::getNameForDefaultAvatar($record), self::background());
    }

    public static function dataUri(string $name, string $background = Brand::THEME_COLOR): string
    {
        $initials = self::initials($name);
        $text = htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $fill = preg_match('/^#[0-9a-fA-F]{3,8}$/', $background) === 1 ? $background : Brand::THEME_COLOR;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="'.$fill.'"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#ffffff" '
            .'font-family="system-ui, -apple-system, Segoe UI, sans-serif" font-size="26" font-weight="600">'
            .$text.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** Up to two letters: first and last word ("Erika Mustermann" → "EM"); an email uses its local part. */
    public static function initials(string $name): string
    {
        $name = trim(str_contains($name, '@') ? strstr($name, '@', true) : $name);
        $words = preg_split('/[\s._-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = [];
        foreach ($words as $word) {
            // Skip leading punctuation such as "[SYSTEM]".
            $clean = (string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $word);
            if ($clean !== '') {
                $letters[] = mb_strtoupper(mb_substr($clean, 0, 1));
            }
        }

        if ($letters === []) {
            return '?';
        }

        return count($letters) === 1 ? $letters[0] : $letters[0].end($letters);
    }

    private static function background(): string
    {
        $shade = FilamentColor::getColor('primary')[600] ?? null;

        return is_string($shade) ? Color::convertToHex($shade) : Brand::THEME_COLOR;
    }
}
