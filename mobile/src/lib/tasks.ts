import type { Member, Task } from './api';
import { fold } from './text';

/** How long finished tasks stay in the list, as on the website. */
const DONE_VISIBLE_DAYS = 7;

/** What someone has to do: their own tasks and those for everyone. */
const isFor = (task: Task, memberId: string) => task.assignee_ids.length === 0 || task.assignee_ids.includes(memberId);

/** The server sorts the open tasks; finished ones come with the latest first. */
export function taskLists(tasks: Task[], { query = '', memberId = null, now = new Date() }: { query?: string; memberId?: string | null; now?: Date }) {
  const words = fold(query).split(/\s+/).filter(Boolean);
  const visible = tasks.filter((task) => {
    const text = fold([task.title, task.notes ?? '', ...task.subtasks.map((subtask) => subtask.title)].join(' '));

    return (memberId === null || isFor(task, memberId)) && words.every((word) => text.includes(word));
  });
  const since = now.getTime() - DONE_VISIBLE_DAYS * 86_400_000;
  const finished = (task: Task) => (task.completed_at === null ? 0 : Date.parse(task.completed_at));

  return {
    open: visible.filter((task) => task.completed_at === null),
    done: visible.filter((task) => finished(task) >= since).sort((a, b) => finished(b) - finished(a)),
  };
}

/** The list of the whole family starts with what is mine; the order of the server stays within both parts. */
export function mineFirst(open: Task[], meId: string) {
  return { mine: open.filter((task) => isFor(task, meId)), others: open.filter((task) => !isFor(task, meId)) };
}

/** Same rule as TaskService::mayChange; the server checks it again. */
export const mayChange = (task: Task, me: Member) => me.role === 'parent' || task.created_by_id === me.id;

/** "2027-01-05" for the day on this iPhone, not in UTC. */
export function toDay(date: Date): string {
  const two = (value: number) => String(value).padStart(2, '0');

  return `${date.getFullYear()}-${two(date.getMonth() + 1)}-${two(date.getDate())}`;
}

export function fromDay(day: string): Date {
  const [year, month, date] = day.split('-').map(Number);

  return new Date(year, month - 1, date);
}

/** Days from today to the due day: 0 is today, below 0 is overdue. */
export function daysUntil(day: string, today = new Date()): number {
  return Math.round((fromDay(day).getTime() - fromDay(toDay(today)).getTime()) / 86_400_000);
}

/** Offered with one tap, as on the website (Task::REPEAT_PRESETS). */
export const REPEAT_PRESETS = [1, 2, 7, 14, 30];

const MAX_REPEAT_DAYS = 365;

/** The number of days someone typed, or null if the server would refuse it. */
export function repeatDays(text: string): number | null {
  const days = /^\s*\d{1,3}\s*$/.test(text) ? Number(text) : 0;

  return days >= 1 && days <= MAX_REPEAT_DAYS ? days : null;
}

/** Same rule as Task::repeatText: full weeks are named as weeks. */
export function repeatUnit(days: number): { unit: 'day' | 'week'; count: number } {
  return days % 7 === 0 ? { unit: 'week', count: days / 7 } : { unit: 'day', count: days };
}

/** Splits a note into text and http(s) links, by the same rule as App\Support\Linkify. */
export function noteParts(text: string): { text: string; url: boolean }[] {
  return text.split(/(\bhttps?:\/\/[^\s<>"']*[^\s<>"'.,;:!?)\]}])/i).flatMap((part, index) => (part === '' ? [] : [{ text: part, url: index % 2 === 1 }]));
}

export type Step = { id: string; title: string };

/** What has to be sent after the steps of a task were edited. Empty steps count as removed. */
export function stepChanges(before: Step[], after: Step[]) {
  const kept = after.map((step) => ({ ...step, title: step.title.trim() })).filter((step) => step.title !== '');
  const old = new Map(before.map((step) => [step.id, step.title]));

  return {
    added: kept.filter((step) => !old.has(step.id)),
    renamed: kept.filter((step) => old.has(step.id) && old.get(step.id) !== step.title),
    removed: before.filter((step) => !kept.some((other) => other.id === step.id)),
  };
}
