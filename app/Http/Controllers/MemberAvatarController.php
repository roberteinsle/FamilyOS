<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\TaskImageController;
use App\Http\Requests\MemberAvatarRequest;
use App\Models\Member;
use App\Models\User;
use App\Services\Family\MemberAvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Page to choose, replace or remove a profile picture. All logic is in MemberAvatarService. */
class MemberAvatarController extends Controller
{
    public function __construct(private MemberAvatarService $avatars) {}

    public function edit(Request $request, Member $member): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('family.avatar', [
            'member' => $this->avatars->mayChange($user, $member),
            'isMe' => $member->user_id === $user->id,
        ]);
    }

    public function store(MemberAvatarRequest $request, Member $member): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('image');
        $this->avatars->set($user, $member, $file);

        return redirect()->route('family.members.avatar.edit', $member)->with('status', 'avatar-saved');
    }

    public function show(Request $request, Member $member): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();

        return TaskImageController::download($this->avatars->file($user, $member));
    }

    public function destroy(Request $request, Member $member): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->avatars->remove($user, $member);

        return redirect()->route('family.members.avatar.edit', $member)->with('status', 'avatar-removed');
    }
}
