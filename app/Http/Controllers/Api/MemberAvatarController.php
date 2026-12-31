<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MemberAvatarRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Models\User;
use App\Services\Family\MemberAvatarService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Profile picture of a member: upload (multipart), download for the family, remove. */
class MemberAvatarController extends Controller
{
    public function __construct(private MemberAvatarService $avatars) {}

    public function store(MemberAvatarRequest $request, Member $member): MemberResource
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('image');

        return new MemberResource($this->avatars->set($user, $member, $file));
    }

    public function show(Request $request, Member $member): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();

        return TaskImageController::download($this->avatars->file($user, $member));
    }

    public function destroy(Request $request, Member $member): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->avatars->remove($user, $member);

        return response()->noContent();
    }
}
