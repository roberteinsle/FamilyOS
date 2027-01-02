<?php

namespace App\Services\Family;

use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use App\Services\Mail\SystemMailLimits;
use App\Support\Email;
use App\Support\SecureToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Invites an email address into a member slot. The invitation link leads to
 * a magic link for exactly that address; consuming it links the account to
 * the member (MagicLinkService calls accept()).
 */
class InvitationService
{
    public function __construct(private FamilyService $families, private SystemMailLimits $limits) {}

    /** Inviting a child needs the consent of the inviting parent; the time of it is kept with the invitation. */
    public function invite(User $actor, Member $member, string $email, bool $parentalConsent = false): Invitation
    {
        $inviter = $this->families->parentOf($actor);

        // Real people must not end up in the sample family of an app review.
        if ($actor->is_review) {
            throw ValidationException::withMessages(['email' => __('This test account cannot send invitations.')]);
        }

        if ($inviter->family_id !== $member->family_id) {
            abort(404);
        }

        if ($member->user_id !== null) {
            throw ValidationException::withMessages(['email' => __('This member already has an account.')]);
        }

        if (! $member->isParent() && ! $parentalConsent) {
            throw ValidationException::withMessages(['parental_consent' => __('Please agree that :name gets an account.', ['name' => $member->name])]);
        }

        $email = Email::normalize($email);
        $this->limits->takeInvitation($email);
        [$token, $hash] = SecureToken::generate();

        $invitation = DB::transaction(function () use ($member, $inviter, $email, $hash) {
            // One open invitation per member: a new one replaces the old.
            Invitation::query()->where('member_id', $member->id)->whereNull('accepted_at')->delete();

            $invitation = new Invitation;
            $invitation->forceFill([
                'family_id' => $member->family_id,
                'member_id' => $member->id,
                'invited_by_id' => $inviter->id,
                'email' => $email,
                'token_hash' => $hash,
                'parental_consent_at' => $member->isParent() ? null : now(),
                'expires_at' => now()->addDays((int) config('familyos.invitation_ttl_days')),
            ])->save();

            return $invitation;
        });

        try {
            Mail::to($email)->send(new InvitationMail($this->url($token), $inviter->name, $member->family->name));
        } catch (Throwable $e) {
            // Standard: report a failed mail, never undo the action. The token is not in the message.
            report($e);
        }

        return $invitation;
    }

    public function url(string $token): string
    {
        // Host only from APP_URL, never from the request (host header poisoning).
        return rtrim((string) config('app.url'), '/').'/invite/'.$token;
    }

    public function findOpen(string $token): ?Invitation
    {
        if (! SecureToken::isWellFormed($token)) {
            return null;
        }

        $invitation = Invitation::query()
            ->where('token_hash', SecureToken::hash($token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->with(['family', 'member'])
            ->first();

        return $invitation?->member === null ? null : $invitation;
    }

    /** Deletes invitations nobody accepted in time; accepted ones stay as proof of the parental consent. */
    public function purgeExpired(): int
    {
        return Invitation::query()->whereNull('accepted_at')->where('expires_at', '<=', now())->delete();
    }

    public function allowsEmail(Invitation $invitation, string $email): bool
    {
        return hash_equals($invitation->email, Email::normalize($email));
    }

    /**
     * Links the user to the invited member. Atomic: only one UPDATE ... WHERE
     * accepted_at IS NULL wins, and the member must still be free.
     */
    public function accept(Invitation $invitation, User $user): bool
    {
        if ($user->member()->exists() || ! $this->allowsEmail($invitation, $user->email)) {
            return false;
        }

        return DB::transaction(function () use ($invitation, $user) {
            $claimed = Invitation::query()
                ->whereKey($invitation->id)
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->update(['accepted_at' => now()]);

            if ($claimed !== 1) {
                return false;
            }

            $linked = Member::query()
                ->whereKey($invitation->member_id)
                ->whereNull('user_id')
                ->update(['user_id' => $user->id, 'updated_at' => now()]);

            if ($linked !== 1) {
                throw new InvitationAlreadyUsed;
            }

            return true;
        });
    }
}
