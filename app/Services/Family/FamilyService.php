<?php

namespace App\Services\Family;

use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All changes to families and members. Controllers (web and API) only call
 * this service; every method checks the actor's rights itself.
 */
class FamilyService
{
    /** Creates a family with the user as its first parent. */
    public function create(User $user, string $familyName, string $memberName): Family
    {
        if ($user->member()->exists()) {
            throw ValidationException::withMessages(['name' => __('You already belong to a family.')]);
        }

        return DB::transaction(function () use ($user, $familyName, $memberName) {
            $family = Family::query()->create(['name' => $familyName]);

            $member = new Member(['name' => $memberName]);
            $member->forceFill([
                'family_id' => $family->id,
                'user_id' => $user->id,
                'role' => Member::ROLE_PARENT,
            ])->save();

            return $family;
        });
    }

    public function rename(User $actor, string $name): Family
    {
        $family = $this->parentOf($actor)->family;
        $family->update(['name' => $name]);

        return $family;
    }

    /**
     * @param  array{name: string, role: string, id?: string|null}  $data  id lets offline clients choose the UUID
     */
    public function addMember(User $actor, array $data): Member
    {
        $family = $this->parentOf($actor)->family;
        app(FamilyLimits::class)->assertCanAddMember($family->id);

        $member = new Member(['name' => $data['name']]);
        $member->forceFill([
            'family_id' => $family->id,
            'role' => $data['role'],
        ]);

        if (! empty($data['id'])) {
            if (Member::withTrashed()->whereKey($data['id'])->exists()) {
                throw ValidationException::withMessages(['id' => __('This ID is already taken.')]);
            }
            $member->forceFill(['id' => $data['id']]);
        }

        $member->save();

        return $member;
    }

    /**
     * @param  array{name?: string, role?: string}  $data
     */
    public function updateMember(User $actor, Member $member, array $data): Member
    {
        $this->assertSameFamily($this->parentOf($actor), $member);

        if (isset($data['role']) && $data['role'] !== Member::ROLE_PARENT) {
            $this->assertKeepsAParent($member);
        }

        if (isset($data['name'])) {
            $member->name = $data['name'];
        }
        if (isset($data['role'])) {
            $member->forceFill(['role' => $data['role']]);
        }
        $member->save();

        return $member;
    }

    public function removeMember(User $actor, Member $member): void
    {
        $self = $this->parentOf($actor);
        $this->assertSameFamily($self, $member);

        if ($member->is($self)) {
            throw ValidationException::withMessages(['member' => __('You cannot remove yourself.')]);
        }

        $this->assertKeepsAParent($member);

        // The picture goes with the member; only the name stays as a tombstone.
        app(MemberAvatarService::class)->forget($member);

        DB::transaction(function () use ($member) {
            // The account stays; it just leaves the family. Soft delete keeps a tombstone for offline clients.
            $member->forceFill(['user_id' => null])->save();
            $member->invitations()->delete();
            $member->delete();
        });
    }

    /** The member slot of the user, or 403. */
    public function memberOf(User $user): Member
    {
        $member = $user->member()->with('family')->first();

        if ($member === null) {
            throw new AuthorizationException(__('You do not belong to a family yet.'));
        }

        return $member;
    }

    /** The member slot of the user if it is a parent, or 403. */
    public function parentOf(User $user): Member
    {
        $member = $this->memberOf($user);

        if (! $member->isParent()) {
            throw new AuthorizationException(__('Only parents can do this.'));
        }

        return $member;
    }

    private function assertSameFamily(Member $actor, Member $member): void
    {
        if ($actor->family_id !== $member->family_id) {
            // Other families' records look like they do not exist.
            abort(404);
        }
    }

    private function assertKeepsAParent(Member $member): void
    {
        if (! $member->isParent()) {
            return;
        }

        $parentsWithAccount = Member::query()
            ->where('family_id', $member->family_id)
            ->where('role', Member::ROLE_PARENT)
            ->whereNotNull('user_id')
            ->whereKeyNot($member->id)
            ->count();

        if ($parentsWithAccount === 0) {
            throw ValidationException::withMessages(['member' => __('A family needs at least one parent with an account.')]);
        }
    }
}
