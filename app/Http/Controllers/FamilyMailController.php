<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyMailRequest;
use App\Models\User;
use App\Services\Mail\FamilyMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Web forms for the family mail account on the family page (parents only). */
class FamilyMailController extends Controller
{
    public function __construct(private FamilyMailService $mail) {}

    public function update(FamilyMailRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->mail->save($user, $request->settings());

        return redirect()->to(route('family.show').'#family-mail')->with('status', 'mail-saved');
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->mail->delete($user);

        return redirect()->to(route('family.show').'#family-mail')->with('status', 'mail-deleted');
    }

    public function test(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->mail->sendTest($user);

        return redirect()->to(route('family.show').'#family-mail')->with('status', 'mail-test-sent');
    }
}
