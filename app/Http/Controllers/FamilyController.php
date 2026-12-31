<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyRequest;
use App\Http\Requests\InvitationRequest;
use App\Http\Requests\MemberRequest;
use App\Models\Member;
use App\Models\User;
use App\Services\Ai\AiProviders;
use App\Services\Ai\FamilyAiService;
use App\Services\Family\FamilyService;
use App\Services\Family\InvitationService;
use App\Services\Mail\FamilyMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Server-rendered family management. All logic is in FamilyService/InvitationService. */
class FamilyController extends Controller
{
    public function __construct(private FamilyService $families) {}

    public function create(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->member()->exists()) {
            return redirect()->route('home');
        }

        return view('family.create');
    }

    public function store(FamilyRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->families->create($user, $request->string('family_name')->toString(), $request->string('name')->toString());

        return redirect()->route('family.show')->with('status', 'family-created');
    }

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $me = $this->families->memberOf($user);

        return view('family.show', [
            'me' => $me,
            'family' => $me->family,
            'members' => $me->family->members()->with('invitations')->orderBy('name')->get(),
            'mailSettings' => $me->isParent() ? app(FamilyMailService::class)->settingsFor($user) : null,
            'aiProviders' => app(AiProviders::class),
            'aiSettings' => $me->isParent() ? app(FamilyAiService::class)->settingsFor($user) : null,
        ]);
    }

    public function storeMember(MemberRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{name: string, role: string} $data */
        $data = $request->safe()->only(['name', 'role']);
        $this->families->addMember($user, $data);

        return redirect()->route('family.show')->with('status', 'member-added');
    }

    public function destroyMember(Request $request, Member $member): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->families->removeMember($user, $member);

        return redirect()->route('family.show')->with('status', 'member-removed');
    }

    public function invite(InvitationRequest $request, Member $member, InvitationService $invitations): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $invitations->invite($user, $member, $request->string('email')->toString(), $request->boolean('parental_consent'));

        return redirect()->route('family.show')->with('status', 'invitation-sent');
    }
}
