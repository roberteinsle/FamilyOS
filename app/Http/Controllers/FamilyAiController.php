<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReturnsToSection;
use App\Http\Requests\FamilyAiRequest;
use App\Models\User;
use App\Services\Ai\FamilyAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Web forms for the family's AI key on the family page (parents only). */
class FamilyAiController extends Controller
{
    use ReturnsToSection;

    public function __construct(private FamilyAiService $ai) {}

    public function update(FamilyAiRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $save = fn () => $this->ai->save($user, $request->string('provider', 'anthropic')->toString(), $request->string('api_key')->toString());

        return $this->inSection($save, 'ai-saved', 'family-ai-status', errorSection: 'ai-key');
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->inSection(fn () => $this->ai->delete($user), 'ai-deleted', 'family-ai-status');
    }

    public function test(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->inSection(fn () => $this->ai->test($user), 'ai-tested', 'family-ai-status', errorBag: 'aiTest');
    }
}
