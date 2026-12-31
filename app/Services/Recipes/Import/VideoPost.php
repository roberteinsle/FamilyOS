<?php

namespace App\Services\Recipes\Import;

/**
 * A single post on TikTok, Instagram or Facebook. The address is built again
 * from the platform and the ID, so nothing a user typed reaches the reader.
 */
final readonly class VideoPost
{
    private function __construct(public string $url, public string $extractors) {}

    public static function fromUrl(string $url): ?self
    {
        [$host, $path, $query] = self::parts($url);

        return match ($host) {
            'tiktok.com' => preg_match('~^/(?:@[^/]*|share|v|embed)(?:/(?:video|photo))?/(\d{5,25})(?:\.html)?/?$~D', $path, $match)
                ? new self("https://www.tiktok.com/@_/video/{$match[1]}", 'TikTok') : null,
            'instagram.com' => preg_match('~^(?:/(?!share/)[\w.]+)?/(?:p|tv|reels?)/([\w-]{5,40})/?$~D', $path, $match)
                ? new self("https://www.instagram.com/p/{$match[1]}/", 'Instagram') : null,
            'facebook.com' => preg_match('~^/(?:reel|[^/]+/videos(?:/[^/]+)?)/(\d{5,25})/?$~D', $path, $match)
                || (preg_match('~^/(?:watch(?:/live)?|video\.php)/?$~D', $path) && preg_match('~^(\d{5,25})$~D', $query['v'] ?? '', $match))
                ? new self("https://www.facebook.com/reel/{$match[1]}", 'facebook,facebook:reel') : null,
            default => null,
        };
    }

    /** Links from the share menu that only redirect to a post. */
    public static function isShort(string $url): bool
    {
        [$host, $path] = self::parts($url);

        return in_array($host, ['vm.tiktok.com', 'vt.tiktok.com', 'fb.watch'], true)
            || ($host === 'tiktok.com' && preg_match('~^/t/\w+/?$~D', $path))
            || (in_array($host, ['instagram.com', 'facebook.com'], true) && preg_match('~^/share/(?:\w+/)?[\w-]+/?$~D', $path));
    }

    /** @return array{string, string, array<string, string>} host without www./m., path, query */
    private static function parts(string $url): array
    {
        $parts = parse_url($url) ?: [];
        parse_str($parts['query'] ?? '', $query);

        return [
            (string) preg_replace('/^(?:www|m|web)\./', '', strtolower($parts['host'] ?? '')),
            $parts['path'] ?? '',
            array_filter($query, is_string(...)),
        ];
    }
}
