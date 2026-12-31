<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReturnsToSection;
use App\Http\Requests\FamilyMailRequest;
use App\Models\User;
use App\Services\Mail\FamilyMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Web forms for the family mail account on the family page (parents only). */
class FamilyMailController extends Controller
{
    use ReturnsToSection;

    public function __construct(private FamilyMailService $mail) {}

    public function update(FamilyMailRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->inSection(fn () => $this->mail->save($user, $request->settings()), 'mail-saved', 'family-mail-status', errorSection: 'family-mail');
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->inSection(fn () => $this->mail->delete($user), 'mail-deleted', 'family-mail-status');
    }

    public function test(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->inSection(fn () => $this->mail->sendTest($user), 'mail-test-sent', 'family-mail-status');
    }
}
