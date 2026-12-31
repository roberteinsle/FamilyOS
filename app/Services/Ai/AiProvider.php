<?php

namespace App\Services\Ai;

/**
 * One AI provider. It only turns content into JSON that matches a schema: no
 * tools, no access to the app. Tests bind Tests\Support\FakeAiProvider.
 */
interface AiProvider
{
    public function key(): string;

    /** Shown in the choice of providers, e.g. "OpenAI (ChatGPT)". */
    public function name(): string;

    /** Website where parents create their key. */
    public function console(): string;

    /** Checks the key without a paid request. */
    public function verify(string $apiKey): void;

    /**
     * @param  string  $instructions  fixed text from the code, never user input
     * @param  string|null  $text  untrusted text to read
     * @param  string|null  $image  untrusted photo to read (WebP)
     * @param  array<string, mixed>  $schema  JSON schema of the answer
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    public function extract(string $apiKey, string $instructions, ?string $text, ?string $image, array $schema): array;
}
