<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyAiRequest;
use App\Models\User;
use App\Services\Ai\FamilyAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Web forms for the family's AI key on the family page (parents only). */
class FamilyAiController extends Controller
{
    public function __construct(private FamilyAiService $ai) {}

    public function update(FamilyAiRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->ai->save($user, $request->string('api_key')->toString());

        return $this->back('ai-saved');
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->ai->delete($user);

        return $this->back('ai-deleted');
    }

    public function test(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->ai->test($user);

        return $this->back('ai-tested');
    }

    private function back(string $status): RedirectResponse
    {
        return redirect()->to(route('family.show').'#family-ai')->with('status', $status);
    }
}
