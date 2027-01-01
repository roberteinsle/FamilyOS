<?php

namespace App\Services\Tasks;

use App\Models\Task;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Search, filter and sort for task lists, shared by the task page and GET /api/tasks.
 * Only values from fixed lists reach ORDER BY; the search term is always a bound value.
 */
final class TaskFilter
{
    /** Pinned first, then by due date (none last), then oldest first. The task page's default. */
    public const SORT_SMART = 'smart';

    /** Longest overdue first, tasks without a date last. */
    public const SORT_DUE = 'due';

    /** The other way round, tasks without a date still last. */
    public const SORT_DUE_LATEST = 'due_latest';

    public const SORT_NEWEST = 'newest';

    public const SORT_OLDEST = 'oldest';

    public const SORT_TITLE = 'title';

    public const SORTS = [self::SORT_SMART, self::SORT_DUE, self::SORT_DUE_LATEST, self::SORT_NEWEST, self::SORT_OLDEST, self::SORT_TITLE];

    /** Filter value for tasks that are meant for everyone (no assignees). */
    public const EVERYONE = 'everyone';

    public const STATUSES = ['open', 'done', 'all'];

    public const MAX_SEARCH = 100;

    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $assignee = null,
        public readonly string $sort = self::SORT_SMART,
        public readonly string $status = 'all',
    ) {}

    /**
     * Validation rules for the query string.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:'.self::MAX_SEARCH],
            'assignee' => ['sometimes', 'nullable', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if ($value !== self::EVERYONE && ! (is_string($value) && preg_match('/^[0-9a-f-]{36}$/i', $value))) {
                    $fail(__('validation.in', ['attribute' => $attribute]));
                }
            }],
            'sort' => ['sometimes', 'nullable', Rule::in(self::SORTS)],
            'status' => ['sometimes', 'nullable', Rule::in(self::STATUSES)],
        ];
    }

    /**
     * @param  array<string, mixed>  $data  validated against rules()
     */
    public static function fromArray(array $data, string $defaultSort = self::SORT_SMART): self
    {
        $search = is_string($data['q'] ?? null) ? trim($data['q']) : '';

        return new self(
            search: $search === '' ? null : $search,
            assignee: is_string($data['assignee'] ?? null) && $data['assignee'] !== '' ? strtolower($data['assignee']) : null,
            sort: is_string($data['sort'] ?? null) ? $data['sort'] : $defaultSort,
            status: is_string($data['status'] ?? null) ? $data['status'] : 'all',
        );
    }

    /** Whether search or a filter narrows the list (the sort order does not count). */
    public function narrows(): bool
    {
        return $this->search !== null || $this->assignee !== null;
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function apply(Builder $query): Builder
    {
        if ($this->search !== null) {
            $pattern = '%'.addcslashes($this->search, '\\%_').'%';
            $query->where(fn (Builder $q) => $q->where('title', 'ilike', $pattern)
                ->orWhere('notes', 'ilike', $pattern)
                ->orWhereHas('subtasks', fn (Builder $sub) => $sub->where('title', 'ilike', $pattern)));
        }

        if ($this->assignee === self::EVERYONE) {
            $query->whereDoesntHave('assignees');
        } elseif ($this->assignee !== null) {
            // What this member has to do: tasks assigned to them and tasks for everyone.
            $query->where(fn (Builder $q) => $q->whereHas('assignees', fn (Builder $a) => $a->whereKey($this->assignee))
                ->orWhereDoesntHave('assignees'));
        }

        if ($this->status === 'open') {
            $query->whereNull('completed_at');
        } elseif ($this->status === 'done') {
            $query->whereNotNull('completed_at');
        }

        return $this->sort($query);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function sort(Builder $query): Builder
    {
        return match ($this->sort) {
            self::SORT_DUE => $query->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('created_at'),
            self::SORT_DUE_LATEST => $query->orderByRaw('due_on is null')->orderByDesc('due_on')->orderBy('created_at'),
            self::SORT_NEWEST => $query->orderByDesc('created_at'),
            self::SORT_OLDEST => $query->orderBy('created_at'),
            self::SORT_TITLE => $query->orderByRaw('lower(title)')->orderBy('created_at'),
            default => $query->orderByRaw('pinned_at is null')->orderBy('pinned_at')
                ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('created_at'),
        };
    }
}
