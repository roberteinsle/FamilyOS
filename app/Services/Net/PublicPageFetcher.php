<?php

namespace App\Services\Net;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\RequestOptions;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\UriInterface;
use Throwable;

/**
 * Fetches a web page whose address a user typed. Every hop is checked: https
 * on port 443 only, public addresses only, and the connection is pinned to
 * the checked address so a second DNS answer cannot redirect it (rebinding).
 */
class PublicPageFetcher
{
    private const MAX_BYTES = 3 * 1024 * 1024;

    private const MAX_REDIRECTS = 5;

    private const TIMEOUT = 15;

    public function __construct(private readonly PublicHostGuard $hosts) {}

    /** @return string the HTML of the page */
    public function html(string $url): string
    {
        // Links are often shared as http; the server itself only speaks https.
        $uri = new Uri((string) preg_replace('~^http://~i', 'https://', trim($url)));

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $response = $this->request($uri);
            if ($response->redirect() && $response->header('Location') !== '') {
                $uri = $this->target($uri, $response->header('Location'));

                continue;
            }
            if (! $response->successful() || ! str_contains(strtolower($response->header('Content-Type')), 'html')) {
                throw new PageUnreachable('Status '.$response->status());
            }

            return substr($response->body(), 0, self::MAX_BYTES);
        }

        throw new PageUnreachable('Too many redirects.');
    }

    /** Where a short link leads, without opening the target; null when it does not redirect. */
    public function location(string $url): ?string
    {
        $uri = new Uri((string) preg_replace('~^http://~i', 'https://', trim($url)));
        $response = $this->request($uri);

        return $response->redirect() && $response->header('Location') !== '' ? (string) $this->target($uri, $response->header('Location')) : null;
    }

    private function target(UriInterface $from, string $location): UriInterface
    {
        $uri = UriResolver::resolve($from, new Uri($location))->withFragment('');

        return $uri->getScheme() === 'http' ? $uri->withScheme('https') : $uri;
    }

    private function request(UriInterface $uri): Response
    {
        $pin = $this->pin($uri);

        try {
            return Http::withUserAgent('Mozilla/5.0 (compatible; '.preg_replace('/[^A-Za-z0-9]/', '', (string) config('app.name')).')')
                ->accept('text/html,application/xhtml+xml')
                ->timeout(self::TIMEOUT)
                ->connectTimeout(5)
                ->withOptions([
                    RequestOptions::ALLOW_REDIRECTS => false,
                    RequestOptions::PROGRESS => function ($total, $loaded): void {
                        if ($total > self::MAX_BYTES || $loaded > self::MAX_BYTES) {
                            throw new PageUnreachable('Page too large.');
                        }
                    },
                    'curl' => [CURLOPT_RESOLVE => [$pin]],
                ])
                ->get((string) $uri);
        } catch (PageUnreachable $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new PageUnreachable('Request failed: '.$e::class);
        }
    }

    /** Checks the address and returns the CURLOPT_RESOLVE entry for it. */
    private function pin(UriInterface $uri): string
    {
        $host = strtolower($uri->getHost());

        // Names only: an IP address in a recipe link is never meant for people.
        if ($uri->getScheme() !== 'https' || $uri->getPort() !== null || $uri->getUserInfo() !== ''
            || ! preg_match('/^(?=.*[a-z])[a-z0-9-]+(\.[a-z0-9-]+)+$/', $host)) {
            throw new PageUnreachable('Address not allowed.');
        }

        $ips = $this->hosts->resolve($host);
        if ($ips === [] || ! $this->hosts->allPublic($ips)) {
            throw new PageUnreachable('Host not allowed.');
        }

        return $host.':443:'.implode(',', array_map(fn (string $ip) => str_contains($ip, ':') ? "[{$ip}]" : $ip, $ips));
    }
}
