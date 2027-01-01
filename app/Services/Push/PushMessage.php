<?php

namespace App\Services\Push;

/** What a push notification shows. The service worker renders it. */
final readonly class PushMessage
{
    public function __construct(
        public string $title,
        public string $body,
        public string $url = '/',
        public ?string $tag = null,
        /** Screen of the iPhone app, when it shows more than the page of the website. */
        public ?string $appPath = null,
    ) {}

    /**
     * @return array{title: string, body: string, url: string, tag: string|null}
     */
    public function toArray(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'tag' => $this->tag];
    }
}
