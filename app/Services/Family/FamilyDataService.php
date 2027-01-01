<?php

namespace App\Services\Family;

use App\Http\Resources\FamilyResource;
use App\Http\Resources\MemberResource;
use App\Models\Family;
use App\Models\FamilyMailSettings;
use App\Models\Invitation;
use App\Models\MagicLink;
use App\Models\Member;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Modules\ModuleRegistry;
use App\Services\Access\AccessRequestService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Data rights (GDPR art. 15, 17, 20): export a family's data, delete one's
 * own account, delete a whole family after a grace period. Modules take part
 * through the registry (App\Modules\Contracts\HasFamilyData).
 */
class FamilyDataService
{
    public function __construct(
        private readonly FamilyService $families,
        private readonly ModuleRegistry $modules,
    ) {}

    /**
     * Everything the family stored, for a parent. Never secrets: no token
     * hashes, passkeys or push keys.
     *
     * @return array<string, mixed>
     */
    public function export(User $actor): array
    {
        $family = $this->families->parentOf($actor)->family;

        $members = $family->members()->with('user')->orderBy('name')->get();
        $modules = [];
        foreach ($this->modules->withFamilyData() as $module) {
            $modules[$module->key()] = $module->exportFamilyData($family);
        }

        return [
            'format' => 'familyos-export',
            'version' => 1,
            'app' => config('app.name'),
            'exported_at' => now()->toIso8601String(),
            'family' => (new FamilyResource($family))->resolve(),
            'members' => $members->map(fn (Member $member) => [
                ...(new MemberResource($member))->resolve(),
                'email' => $member->user?->email,
            ])->all(),
            'invitations' => $family->invitations()->orderBy('created_at')->get()->map(fn (Invitation $invitation) => [
                'member_id' => $invitation->member_id,
                'email' => $invitation->email,
                'expires_at' => $invitation->expires_at->toIso8601String(),
                'accepted_at' => $invitation->accepted_at?->toIso8601String(),
                'parental_consent_at' => $invitation->parental_consent_at?->toIso8601String(),
            ])->all(),
            // Without username and password: exports never contain secrets.
            'mail_settings' => FamilyMailSettings::query()->where('family_id', $family->id)->first()
                ?->only(['host', 'port', 'from_address', 'from_name', 'enabled', 'daily_limit']),
            'notification_preferences' => NotificationPreference::query()
                ->whereIn('user_id', $members->pluck('user_id')->filter()->all())
                ->orderBy('user_id')->orderBy('type')->get()
                ->map(fn (NotificationPreference $preference) => [
                    'member_id' => $members->firstWhere('user_id', $preference->user_id)?->id,
                    'type' => $preference->type,
                    'channel' => $preference->channel,
                ])->all(),
            'modules' => $modules,
        ];
    }

    /**
     * Deletes the user's account right away. The member slot stays in the
     * family without an account (like a small child), so tasks keep their
     * names. The last parent with an account has to delete the family instead.
     */
    public function deleteAccount(User $user, string $confirmation): void
    {
        $this->assertConfirmed($confirmation, $user->email);

        $member = $user->member()->first();

        if ($member !== null && $member->isParent() && ! $this->hasOtherParentWithAccount($member)
            && $this->familyHasOtherAccounts($member)) {
            throw ValidationException::withMessages([
                'account' => __('You are the last parent with an account. Make someone else a parent or delete the whole family first.'),
            ]);
        }

        DB::transaction(function () use ($user, $member) {
            $user->tokens()->delete();
            MagicLink::query()->where('email', $user->email)->delete();
            app(AccessRequestService::class)->forget($user->email);
            // Passkeys and push subscriptions cascade; members.user_id is set to null.
            $user->delete();

            // Nobody with an account is left: the family cannot be reached any more, so it goes too.
            if ($member !== null && ! Member::query()->where('family_id', $member->family_id)->whereNotNull('user_id')->exists()) {
                $member->family->forceFill(['deletion_requested_at' => now()->subDays(Family::DELETION_GRACE_DAYS)])->save();
            }
        });

        if ($member !== null) {
            // Only the name stays in the family, not the person's picture.
            app(MemberAvatarService::class)->forget($member->refresh());
        }

        if ($member !== null && $member->family->deletion_requested_at !== null) {
            $this->purgeDueFamilies();
        }
    }

    /** A parent asks to delete the family; it is purged after the grace period and can be restored until then. */
    public function requestFamilyDeletion(User $actor, string $confirmation): Family
    {
        $family = $this->families->parentOf($actor)->family;
        $this->assertConfirmed($confirmation, $family->name);

        if ($family->deletion_requested_at === null) {
            $family->forceFill(['deletion_requested_at' => now()])->save();
        }

        return $family;
    }

    public function cancelFamilyDeletion(User $actor): Family
    {
        $family = $this->families->parentOf($actor)->family;
        $family->forceFill(['deletion_requested_at' => null])->save();

        return $family;
    }

    /**
     * Removes every family whose grace period is over: module data (files),
     * then the family row, which cascades to members, invitations and module
     * tables. Accounts stay; their owners can delete them or start a new family.
     *
     * @return int number of purged families
     */
    public function purgeDueFamilies(): int
    {
        $due = Family::query()
            ->whereNotNull('deletion_requested_at')
            ->where('deletion_requested_at', '<=', now()->subDays(Family::DELETION_GRACE_DAYS))
            ->get();

        foreach ($due as $family) {
            foreach ($this->modules->withFamilyData() as $module) {
                $module->purgeFamilyData($family);
            }
            DB::transaction(function () use ($family) {
                // Members are soft-deleted rows; the hard delete of the family removes them for good.
                Member::withTrashed()->where('family_id', $family->id)->update(['user_id' => null]);
                $family->delete();
            });
            Log::info('Purged a deleted family.', ['family_id' => $family->id]);
        }

        return $due->count();
    }

    /** Deleting needs the user to type the family name or their email: no deletion by a stray tap. */
    private function assertConfirmed(string $confirmation, string $expected): void
    {
        if (mb_strtolower(trim($confirmation)) !== mb_strtolower(trim($expected))) {
            throw ValidationException::withMessages(['confirmation' => __('The confirmation does not match.')]);
        }
    }

    private function hasOtherParentWithAccount(Member $member): bool
    {
        return Member::query()
            ->where('family_id', $member->family_id)
            ->where('role', Member::ROLE_PARENT)
            ->whereNotNull('user_id')
            ->whereKeyNot($member->id)
            ->exists();
    }

    private function familyHasOtherAccounts(Member $member): bool
    {
        return Member::query()
            ->where('family_id', $member->family_id)
            ->whereNotNull('user_id')
            ->whereKeyNot($member->id)
            ->exists();
    }
}
