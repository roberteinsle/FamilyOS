{{-- "for you and Max" / "for everyone": who a task is meant for. Expects $task->assignees loaded. --}}
{{ \App\Support\AssigneeLabel::for($task, $me) }}
