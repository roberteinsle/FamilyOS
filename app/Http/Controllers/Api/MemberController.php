<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvitationRequest;
use App\Http\Requests\MemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Models\User;
use App\Services\Family\FamilyService;
use App\Services\Family\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MemberController extends Controller
{
    public function __construct(private FamilyService $families) {}

    /**
     * Members of the own family. With ?since=<ISO 8601> only changes since
     * then, including removed members (deleted_at set), for offline sync.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['since' => ['sometimes', 'date']]);

        /** @var User $user */
        $user = $request->user();
        $family = $this->families->memberOf($user)->family;

        $query = $family->members()->orderBy('name');

        if (isset($data['since'])) {
            $query->withTrashed()->where('updated_at', '>', $data['since']);
        }

        return MemberResource::collection($query->get())
            ->additional(['meta' => ['server_time' => now()->toIso8601String()]]);
    }

    public function store(MemberRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{name: string, role: string, id?: string|null} $data */
        $data = $request->validated();

        return (new MemberResource($this->families->addMember($user, $data)))->response()->setStatusCode(201);
    }

    public function update(MemberRequest $request, Member $member): MemberResource
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{name?: string, role?: string} $data */
        $data = $request->validated();

        return new MemberResource($this->families->updateMember($user, $member, $data));
    }

    public function destroy(Request $request, Member $member): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->families->removeMember($user, $member);

        return response()->noContent();
    }

    public function invite(InvitationRequest $request, Member $member, InvitationService $invitations): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $invitations->invite($user, $member, $request->string('email')->toString(), $request->boolean('parental_consent'));

        return response()->json(['message' => __('Invitation sent.')], 202);
    }
}
