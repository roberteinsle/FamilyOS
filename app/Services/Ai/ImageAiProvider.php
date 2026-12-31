<?php

namespace App\Services\Ai;

/** A provider that can also create a picture. */
interface ImageAiProvider extends AiProvider
{
    /** False when the operator set no image model. */
    public function canDraw(): bool;

    /**
     * @return string the bytes of the picture, still to be re-encoded by ImageSanitizer
     *
     * @throws AiException
     */
    public function draw(string $apiKey, string $prompt): string;
}
