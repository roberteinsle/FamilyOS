<?php

namespace App\Services\Auth;

use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use App\Services\Family\FamilyDataService;
use App\Services\Family\FamilyService;
use App\Services\Recipes\RecipeService;
use App\Services\Shopping\ShoppingService;
use App\Services\Tasks\TaskService;
use App\Support\Email;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Sign-in with a fixed code for the people who review the app for a store:
 * they cannot open a link that is mailed to someone else. It opens exactly
 * one account, which this class creates itself (users.is_review) with a
 * family of sample data. It never opens an account of a real person, even
 * when its address is configured by mistake. Off unless the operator sets
 * both REVIEW_EMAIL and REVIEW_CODE; taking them away deletes the account.
 */
class ReviewAccess
{
    /** Letters and digits of the code; shorter ones could be guessed and switch the access off. */
    public const MIN_CODE_LENGTH = 16;

    /** After this a new sign-in starts with fresh sample data: dates fit again, changes of the last review are gone. */
    private const FRESH_HOURS = 24;

    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyDataService $data,
        private readonly TaskService $tasks,
        private readonly RecipeService $recipes,
        private readonly ShoppingService $shopping,
    ) {}

    public static function enabled(): bool
    {
        $email = self::email();

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && ! Email::isAdminEmail($email)
            && strlen(self::normalizeCode(config('familyos.review.code'))) >= self::MIN_CODE_LENGTH;
    }

    /** Whether the operator tried to switch it on, also when something is missing. */
    public static function configured(): bool
    {
        return self::email() !== '' || filled(config('familyos.review.code'));
    }

    /** The account to sign in, with its sample family; null for every wrong input. */
    public function verify(string $email, #[SensitiveParameter] string $code): ?User
    {
        if (! self::enabled()) {
            return null;
        }

        $codeFits = hash_equals(self::normalizeCode(config('familyos.review.code')), self::normalizeCode($code));
        $emailFits = hash_equals(self::email(), Email::normalize($email));
        if (! $codeFits || ! $emailFits) {
            return null;
        }

        // Two reviewers at the same moment must not build the family twice.
        return Cache::lock('review-access', 30)->block(10, fn () => $this->account());
    }

    /** Deletes the account and its family once the operator has switched the access off or changed the address. */
    public function retire(): int
    {
        $users = User::query()->where('is_review', true)
            ->when(self::enabled(), fn ($query) => $query->where('email', '!=', self::email()))
            ->get();
        $users->each(fn (User $user) => $this->data->deleteAccount($user, $user->email));

        return $users->count();
    }

    private function account(): ?User
    {
        $user = User::query()->where('email', self::email())->first();
        if ($user !== null && ! $user->is_review) {
            return null;
        }

        if ($user === null) {
            $user = new User;
            $user->forceFill(['email' => self::email(), 'is_review' => true, 'email_verified_at' => now()]);
        }
        $user->forceFill(['locale' => app()->getLocale(), 'last_login_at' => now()])->save();

        $family = $user->member?->family;
        if ($family !== null && ($family->deletion_requested_at !== null || $family->created_at->lt(now()->subHours(self::FRESH_HOURS)))) {
            $family->forceFill(['deletion_requested_at' => now()->subDays(Family::DELETION_GRACE_DAYS)])->save();
            $this->data->purgeDueFamilies();
            $user->unsetRelation('member');
            $family = null;
        }
        if ($family === null) {
            DB::transaction(fn () => $this->seed($user));
            $user->unsetRelation('member');
        }

        return $user;
    }

    private function seed(User $user): void
    {
        $samples = require resource_path('data/review-family.php');
        $sample = $samples[app()->getLocale()] ?? $samples['en'];

        $this->families->create($user, $sample['family'], $sample['members'][0]);
        $user->unsetRelation('member');
        $ids = [$this->families->memberOf($user)->id];
        foreach (array_slice($sample['members'], 1) as $index => $name) {
            $ids[] = $this->families->addMember($user, ['name' => $name, 'role' => $index === 0 ? Member::ROLE_PARENT : Member::ROLE_CHILD])->id;
        }

        foreach ($sample['tasks'] as $task) {
            $created = $this->tasks->create($user, [
                'title' => $task['title'],
                'notes' => $task['notes'] ?? null,
                'due_on' => isset($task['due']) ? now()->addDays($task['due'])->toDateString() : null,
                'repeat_days' => $task['repeat'] ?? null,
                'pinned' => $task['pinned'] ?? false,
                'assignee_ids' => array_map(fn (int $member) => $ids[$member], $task['for'] ?? []),
                'subtasks' => array_map(fn (string $title) => ['title' => $title], $task['steps'] ?? []),
            ]);
            if ($task['done'] ?? false) {
                $this->tasks->complete($user, $created);
            }
        }

        foreach ($sample['recipes'] as $recipe) {
            $this->recipes->create($user, $recipe);
        }

        // One finished trip, so the list has products to suggest.
        foreach ($sample['bought'] as $product) {
            $this->shopping->update($user, [...$product, 'quantity' => 1, 'got' => true]);
        }
        $this->shopping->finishTrip($user, (string) Str::uuid());
        foreach ($sample['shopping'] as $product) {
            $this->shopping->update($user, ['quantity' => 1, ...$product]);
        }
    }

    private static function email(): string
    {
        return Email::normalize(config('familyos.review.email'));
    }

    /** Typed from a note on a phone: spaces, hyphens and capitals do not matter. */
    private static function normalizeCode(#[SensitiveParameter] mixed $code): string
    {
        return is_string($code) ? strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', $code)) : '';
    }
}
