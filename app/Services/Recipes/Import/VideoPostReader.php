<?php

namespace App\Services\Recipes\Import;

use App\Services\Net\PageUnreachable;
use App\Services\Net\PublicPageFetcher;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reads the description, the platform's subtitles and the addresses of the
 * preview pictures of a public video post with yt-dlp. The video itself is not downloaded.
 */
class VideoPostReader
{
    private const TIMEOUT = 60;

    private const MAX_REDIRECTS = 4;

    private const MAX_SUBTITLE_BYTES = 200_000;

    public function __construct(private readonly PublicPageFetcher $pages) {}

    /** The post behind a link, also behind the short links of the share menu. */
    public function find(string $url): ?VideoPost
    {
        for ($hop = 0; $hop < self::MAX_REDIRECTS; $hop++) {
            $post = VideoPost::fromUrl($url);
            if ($post !== null || ! VideoPost::isShort($url)) {
                return $post;
            }
            $url = $this->pages->location($url) ?? '';
        }

        return null;
    }

    /**
     * @return array{text: string, images: list<string>} untrusted; best picture first, the text may be empty
     *
     * @throws PageUnreachable
     */
    public function read(VideoPost $post, string $locale): array
    {
        $folder = sys_get_temp_dir().'/post-'.Str::random(24);
        File::makeDirectory($folder, 0700);

        try {
            $result = Process::path($folder)
                ->timeout(self::TIMEOUT)
                // The program needs none of the app's settings and secrets.
                ->env(['PATH' => (string) getenv('PATH'), 'HOME' => $folder, 'LANG' => 'C.UTF-8'] + array_fill_keys(array_keys(getenv()), false))
                ->run([
                    (string) config('familyos.video.yt_dlp'), '--ignore-config', '--no-cache-dir', '--no-playlist', '--playlist-items', '1',
                    '--no-write-playlist-metafiles', '--skip-download', '--ignore-no-formats-error', '--no-progress',
                    '--use-extractors', $post->extractors, '--socket-timeout', '15', '--retries', '1',
                    '--write-info-json', '--write-subs', '--write-auto-subs', '--sub-langs', 'all', '--sub-format', 'vtt',
                    '--output', $folder.'/post.%(ext)s', '--', $post->url,
                ]);
            // A failed subtitle also fails the command, so the file decides.
            if (! File::exists($folder.'/post.info.json')) {
                Log::warning('Video post not readable.', ['platform' => $post->extractors, 'exit_code' => $result->exitCode(), 'error' => Str::limit(trim($result->errorOutput()), 300)]);
                throw new PageUnreachable('Post not readable.');
            }

            $info = json_decode(File::get($folder.'/post.info.json'), true);
            $description = is_array($info) ? ($info['description'] ?? $info['title'] ?? '') : '';
            $spoken = $this->subtitles($folder, $locale);

            return [
                'text' => trim((is_string($description) ? $description : '').($spoken === '' ? '' : "\n\nSpoken in the video:\n".$spoken)),
                'images' => self::images(is_array($info) ? $info : []),
            ];
        } catch (PageUnreachable $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('Video post not readable.', ['error' => $e::class]);
            throw new PageUnreachable('Post not readable.');
        } finally {
            File::deleteDirectory($folder);
        }
    }

    /**
     * yt-dlp lists the best picture last and repeats it as "thumbnail".
     *
     * @param  array<mixed>  $info
     * @return list<string>
     */
    private static function images(array $info): array
    {
        $listed = is_array($info['thumbnails'] ?? null) ? array_reverse(array_column($info['thumbnails'], 'url')) : [];

        return array_values(array_unique(array_filter([$info['thumbnail'] ?? null, ...$listed], is_string(...))));
    }

    /** Subtitles in the reader's language, else the first ones; the text without times. */
    private function subtitles(string $folder, string $locale): string
    {
        $files = File::glob($folder.'/post.*.vtt');
        $own = array_values(array_filter($files, fn (string $file) => str_starts_with(basename($file), "post.{$locale}")));
        $file = $own[0] ?? $files[0] ?? null;
        if ($file === null) {
            return '';
        }

        $lines = preg_split('/\R/', mb_scrub((string) file_get_contents($file, length: self::MAX_SUBTITLE_BYTES))) ?: [];
        $text = [];
        foreach ($lines as $line) {
            $line = trim(strip_tags($line));
            if ($line !== '' && $line !== end($text) && ! str_starts_with($line, 'WEBVTT') && ! str_contains($line, '-->') && ! ctype_digit($line)) {
                $text[] = $line;
            }
        }

        return implode("\n", $text);
    }
}
