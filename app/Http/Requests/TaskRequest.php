<?php

namespace App\Http\Requests;

use App\Models\Task;
use App\Services\Tasks\TaskService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Creating (title required) or updating (only the fields sent) a task.
 *
 * @phpstan-import-type TaskInput from TaskService
 */
class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }

        // Legacy single assignment, e.g. still waiting in an offline queue.
        if ($this->has('assignee_id') && ! $this->has('assignee_ids')) {
            $id = $this->input('assignee_id');
            $this->merge(['assignee_ids' => is_string($id) && $id !== '' ? [$id] : []]);
        }

        // Plain form without JavaScript: a quick pick or an own number of days.
        if ($this->has('repeat') && ! $this->has('repeat_days')) {
            $this->merge(['repeat_days' => $this->input('repeat') === 'custom' ? $this->input('repeat_custom') : $this->input('repeat')]);
        }

        // Plain form without JavaScript: one subtask per line.
        if (is_string($this->input('subtasks_text')) && ! $this->has('subtasks')) {
            $lines = preg_split('/\R/', $this->input('subtasks_text')) ?: [];
            $titles = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
            $this->merge(['subtasks' => array_map(fn ($title) => ['title' => $title], $titles)]);
        }

        if (is_array($this->input('subtasks'))) {
            $this->merge(['subtasks' => array_map(
                fn ($subtask) => is_array($subtask) && is_string($subtask['title'] ?? null)
                    ? ['title' => trim($subtask['title'])] + $subtask
                    : $subtask,
                $this->input('subtasks'),
            )]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'id' => $creating ? ['sometimes', 'nullable', 'uuid'] : ['prohibited'],
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:200'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'due_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'repeat_days' => ['sometimes', 'nullable', 'required_if:repeat,custom', 'integer', 'between:1,'.Task::MAX_REPEAT_DAYS],
            'assignee_ids' => ['sometimes', 'nullable', 'array', 'max:50'],
            'assignee_ids.*' => ['uuid', 'distinct'],
            'pinned' => ['sometimes', 'boolean'],
            'subtasks' => $creating ? ['sometimes', 'array', 'max:'.TaskService::MAX_SUBTASKS] : ['prohibited'],
            'subtasks.*' => ['array:id,title'],
            'subtasks.*.id' => ['sometimes', 'nullable', 'uuid', 'distinct'],
            'subtasks.*.title' => ['required', 'string', 'max:200'],
            // Plain form only: photos picked with the new task (the API uploads them one by one).
            'images' => $creating ? ['sometimes', 'array', 'max:'.(int) config('familyos.task_images.max_per_task')] : ['prohibited'],
            'images.*' => TaskImageRequest::imageRules(),
        ];
    }

    /**
     * Names for error messages, because people see them next to the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['subtasks.*.title' => __('subtask'), 'images.*' => __('photo')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['repeat_days.*' => __('Enter a number of days from 1 to :max.', ['max' => Task::MAX_REPEAT_DAYS])];
    }

    /**
     * Only the fields the services know; the web form's helper fields are dropped.
     *
     * @return TaskInput
     */
    public function taskData(): array
    {
        /** @var TaskInput $data */
        $data = $this->safe()->only(['id', 'title', 'notes', 'due_on', 'repeat_days', 'assignee_ids', 'pinned', 'subtasks']);

        if (isset($data['repeat_days'])) {
            $data['repeat_days'] = (int) $data['repeat_days'];
        }

        if (array_key_exists('pinned', $data)) {
            $data['pinned'] = $this->boolean('pinned');
        }

        return $data;
    }
}
