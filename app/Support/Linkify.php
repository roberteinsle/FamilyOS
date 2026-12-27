<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Turns plain text from users (task notes) into safe HTML: everything is
 * escaped, only http(s) URLs become links. Links open in a new tab and send
 * no referrer, so nothing of the app leaks to the linked site.
 */
class Linkify
{
    private const URL = '~\bhttps?://[^\s<>"\']+~iu';

    /** Characters that usually end a sentence rather than the URL. */
    private const TRAILING = '.,;:!?)]}';

    public static function html(?string $text): HtmlString
    {
        if ($text === null || $text === '') {
            return new HtmlString('');
        }

        $html = '';
        $offset = 0;

        preg_match_all(self::URL, $text, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as [$url, $position]) {
            $trimmed = rtrim($url, self::TRAILING);
            $html .= e(substr($text, $offset, $position - $offset));
            $html .= '<a href="'.e($trimmed).'" class="text-link break-all" target="_blank" rel="noopener noreferrer nofollow">'.e($trimmed).'</a>';
            $offset = $position + strlen($trimmed);
        }

        $html .= e(substr($text, $offset));

        return new HtmlString($html);
    }
}
