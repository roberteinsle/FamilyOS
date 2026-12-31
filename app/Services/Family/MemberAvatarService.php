<?php

namespace App\Services\Family;

use App\Models\Member;
use App\Models\User;
use App\Support\ImageSanitizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Profile pictures of family members. Everyone changes their own, parents
 * change those of all members (small children have no account); the whole
 * family sees them. Files are square WebP without metadata on the private
 * disk "member-avatars" under {family}/{member}/{avatar}.webp.
 */
class MemberAvatarService
{
    public function __construct(private FamilyService $families, private ImageSanitizer $sanitizer) {}

    /** The member, if the actor may change its picture: 404 for other families, 403 without the right. */
    public function mayChange(User $actor, Member $member): Member
    {
        $me = $this->sameFamily($actor, $member);

        if (! $me->isParent() && ! $me->is($member)) {
            throw new AuthorizationException(__('Only parents can do this.'));
        }

        return $member;
    }

    public function set(User $actor, Member $member, UploadedFile $file): Member
    {
        $this->mayChange($actor, $member);

        $clean = $this->sanitizer->sanitize($file->getRealPath() ?: '', (int) config('familyos.avatars.side'), square: true);

        $old = $member->avatarPath();
        $member->forceFill(['avatar_id' => (string) Str::uuid7()]);
        $new = (string) $member->avatarPath();

        $this->disk()->put($new, $clean['data']);

        try {
            $member->save(); // Also moves updated_at, so offline clients sync it.
        } catch (Throwable $e) {
            $this->disk()->delete($new);
            throw $e;
        }

        if ($old !== null) {
            $this->disk()->delete($old);
        }

        return $member;
    }

    public function remove(User $actor, Member $member): Member
    {
        $this->mayChange($actor, $member);
        $this->forget($member);

        return $member;
    }

    /** Drops the picture without a rights check: the member leaves the family or deletes the account. */
    public function forget(Member $member): void
    {
        if ($member->avatar_id !== null) {
            $member->forceFill(['avatar_id' => null])->save();
        }
        $this->disk()->deleteDirectory("{$member->family_id}/{$member->id}");
    }

    /** Absolute path of the file, after checking the actor's family (404 otherwise). */
    public function file(User $actor, Member $member): string
    {
        $this->sameFamily($actor, $member);
        $path = $member->avatarPath();

        if ($path === null || ! $this->disk()->exists($path)) {
            abort(404);
        }

        return $this->disk()->path($path);
    }

    private function sameFamily(User $actor, Member $member): Member
    {
        $me = $this->families->memberOf($actor);

        if ($me->family_id !== $member->family_id) {
            abort(404);
        }

        return $me;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('member-avatars');
    }
}
