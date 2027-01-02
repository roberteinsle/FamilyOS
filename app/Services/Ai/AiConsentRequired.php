<?php

namespace App\Services\Ai;

use App\Services\Instance\InstanceService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** The person has not said yet whether what they share may go to the family's AI provider. Nothing was read or sent. */
class AiConsentRequired extends RuntimeException
{
    public function __construct(private readonly string $provider, private readonly string $name)
    {
        parent::__construct('AI consent required');
    }

    public function report(): bool
    {
        return true; // An ordinary answer, nothing for the log.
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => __('May :provider read what you share? Please answer first.', ['provider' => $this->name]),
            'ai_consent' => [
                'provider' => $this->provider,
                'provider_name' => $this->name,
                'privacy_url' => app(InstanceService::class)->legalLinks()['privacy']['url'] ?? null,
            ],
        ], 409);
    }
}
